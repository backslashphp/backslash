<?php

declare(strict_types=1);

namespace Backslash\Repository;

use Backslash\EventBus\EventBus;
use Backslash\EventNameResolver\MatchingClassEventNameResolverAdapter;
use Backslash\EventStore\EventStore;
use Backslash\Pdo\PdoProxy;
use Backslash\PdoEventStore\JsonEventSerializer;
use Backslash\PdoEventStore\JsonMetadataSerializer;
use Backslash\PdoEventStore\PdoEventStoreAdapter;
use Backslash\Shared\Model\StudentNameChangeModel;
use Backslash\Shared\Model\StudentRegistrationModel;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
use RuntimeException;

class RepositoryTest extends TestCase
{
    private Repository $repository;

    private TestEventBusMiddleware $testEventBusMiddleware;

    public function setUp(): void
    {
        parent::setUp();

        $pdo = new PdoProxy(fn () => new PDO('sqlite::memory:'));
        $eventNameResolver = new MatchingClassEventNameResolverAdapter();
        $adapter = new PdoEventStoreAdapter(
            $pdo,
            $eventNameResolver,
            new JsonEventSerializer($eventNameResolver),
            new JsonMetadataSerializer(),
            fn () => Uuid::uuid4()->toString(),
        );
        $adapter->setupDatabase();
        $this->testEventBusMiddleware = new TestEventBusMiddleware();
        $eventBus = new EventBus();
        $eventBus->addMiddleware($this->testEventBusMiddleware);
        $this->repository = new Repository(new AppendThenPublishAdapter(new EventStore($adapter), $eventBus));
    }

    #[Test]
    public function it_creates_stores_and_loads_model(): void
    {
        $studentId = Uuid::uuid4()->toString();

        $this->assertFalse($this->testEventBusMiddleware->wasCalled());

        /** @var StudentRegistrationModel $model */
        $model = $this->repository->loadModel(StudentRegistrationModel::class, StudentRegistrationModel::getQuery($studentId));
        $this->assertInstanceOf(StudentRegistrationModel::class, $model);
        $this->assertCount(0, $model->getChanges());

        $model->register($studentId, 'John Smith');
        $this->assertCount(1, $model->getChanges());
        $this->repository->storeChanges($model);

        /** @var StudentNameChangeModel $model */
        $model = $this->repository->loadModel(StudentNameChangeModel::class, StudentNameChangeModel::getQuery($studentId));
        $model->changeName('Jane Doe');
        $this->repository->storeChanges($model);

        $this->assertTrue($this->testEventBusMiddleware->wasCalled());
    }

    #[Test]
    public function it_executes_middlewares_in_lifo_order(): void
    {
        $output = [];
        $this->repository->addMiddleware(new TestRepositoryMiddleware('mw1', $output));
        $this->repository->addMiddleware(new TestRepositoryMiddleware('mw2', $output));
        $this->repository->addMiddleware(new TestRepositoryMiddleware('mw3', $output));

        $this->repository->loadModel(StudentRegistrationModel::class, null);
        $this->assertEquals(
            $output,
            [
                'before mw3',
                'before mw2',
                'before mw1',
                'after mw1',
                'after mw2',
                'after mw3',
            ],
        );
    }

    #[Test]
    public function it_adds_inner_middleware_closest_to_core(): void
    {
        $output = [];
        $this->repository->addMiddleware(new TestRepositoryMiddleware('outer', $output));
        $this->repository->addInnerMiddleware(new TestRepositoryMiddleware('inner', $output));

        $this->repository->loadModel(StudentRegistrationModel::class, null);
        $this->assertEquals(
            [
                'before outer',
                'before inner',
                'after inner',
                'after outer',
            ],
            $output,
        );
    }

    #[Test]
    public function it_refuses_to_store_a_model_it_did_not_load(): void
    {
        $model = new StudentRegistrationModel();
        $model->register('1', 'John Smith');

        $this->expectException(ModelNotLoadedException::class);
        $this->expectExceptionMessage(StudentRegistrationModel::class);
        $this->repository->storeChanges($model);
    }

    #[Test]
    public function it_refuses_to_store_a_model_twice(): void
    {
        $model = $this->repository->loadModel(StudentRegistrationModel::class, StudentRegistrationModel::getQuery('1'));
        $model->register('1', 'John Smith');
        $this->repository->storeChanges($model);

        $this->expectException(ModelNotLoadedException::class);
        $this->repository->storeChanges($model);
    }

    #[Test]
    public function it_keeps_model_not_loaded_exception_catchable_as_runtime_exception(): void
    {
        $this->expectException(RuntimeException::class);
        $this->repository->storeChanges(new StudentRegistrationModel());
    }

    #[Test]
    public function it_does_not_let_a_new_model_inherit_the_load_of_a_released_one(): void
    {
        // Load and release models until PHP hands a released object id to a model that was never loaded.
        for ($i = 0; $i < 100; $i++) {
            $loaded = $this->repository->loadModel(StudentRegistrationModel::class, StudentRegistrationModel::getQuery('1'));
            $releasedId = spl_object_id($loaded);
            unset($loaded);

            $notLoaded = new StudentRegistrationModel();
            if (spl_object_id($notLoaded) === $releasedId) {
                $notLoaded->register('1', 'John Smith');
                $this->expectException(ModelNotLoadedException::class);
                $this->repository->storeChanges($notLoaded);
            }
        }
        $this->fail('PHP never reused the object id of a released model.');
    }
}
