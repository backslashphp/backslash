---
title: "Providing Metadata"
weight: 2
---

A metadata provider gives each new event its metadata: contextual information like the current tenant, the
authenticated user, or a correlation ID. Metadata is stored with the event, and is read back with it.

The provider is called when a model records an event. The metadata it returns is final: the model's apply method, the
event store and the event handlers all see the same metadata.

## Understanding metadata providers

A metadata provider implements `MetadataProviderInterface`:

```php
interface MetadataProviderInterface
{
    public function provide(EventInterface $event): Metadata;
}
```

`Metadata` is an immutable set of string values. `with()` returns a new instance:

```php
$metadata = new Metadata()->with('tenant_id', 'tenant-A')->with('user_id', '42');

$metadata->get('tenant_id'); // 'tenant-A'
$metadata->has('user_id');   // true
$metadata->toArray();        // ['tenant_id' => 'tenant-A', 'user_id' => '42']
```

The provider can receive services as dependencies when contextual information is needed. Common metadata includes:

- Current tenant in multi-tenant applications
- Authenticated user information
- Correlation IDs for request tracing
- Execution context (batch job, API request, CLI command)

## Creating a metadata provider

Here's an example provider that adds tenant, user and correlation information:

```php
use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\MetadataProvider\MetadataProviderInterface;

final class AppMetadataProvider implements MetadataProviderInterface
{
    private TenantService $tenantService;

    private AuthService $authService;

    private CorrelationIdService $correlationService;

    public function __construct(
        TenantService $tenantService,
        AuthService $authService,
        CorrelationIdService $correlationService,
    ) {
        $this->tenantService = $tenantService;
        $this->authService = $authService;
        $this->correlationService = $correlationService;
    }

    public function provide(EventInterface $event): Metadata
    {
        $metadata = new Metadata()->with('correlation_id', $this->correlationService->get());

        if ($this->tenantService->hasTenant()) {
            $metadata = $metadata->with('tenant_id', $this->tenantService->getCurrentTenantId());
        }

        if ($this->authService->isAuthenticated()) {
            $metadata = $metadata->with('user_id', $this->authService->getCurrentUserId());
        }

        return $metadata;
    }
}
```

Providers compose by decoration: each provider can wrap another and add its own values.

```php
final class CorrelationIdMetadataProvider implements MetadataProviderInterface
{
    private MetadataProviderInterface $inner;

    private CorrelationIdService $correlationService;

    public function __construct(MetadataProviderInterface $inner, CorrelationIdService $correlationService)
    {
        $this->inner = $inner;
        $this->correlationService = $correlationService;
    }

    public function provide(EventInterface $event): Metadata
    {
        return $this->inner->provide($event)->with('correlation_id', $this->correlationService->get());
    }
}

$provider = new CorrelationIdMetadataProvider(new EmptyMetadataProvider(), $correlationService);
```

## Registering the provider

Pass the provider to the `EventStore`. It gives it to every model it loads:

```php
use Backslash\EventStore\EventStore;

$eventStore = new EventStore(
    $adapter,
    $eventBus,
    metadataProvider: new AppMetadataProvider($tenantService, $authService, $correlationService),
);
```

Without a provider, the `EventStore` uses `EmptyMetadataProvider`, and new events have empty metadata.

## Using metadata

Metadata is available wherever the event is. A model's apply method can receive it as a second parameter:

```php
protected function applyCourseDefinedEvent(CourseDefinedEvent $event, Metadata $metadata): void
{
    $this->courseId = $event->courseId;
    $this->tenantId = $metadata->get('tenant_id');
}
```

Event handlers find it in the event's envelope:

```php
class NotificationHandler implements EventHandlerInterface
{
    use EventHandlerTrait;

    private function handleStudentSubscribedToCourseEvent(
        StudentSubscribedToCourseEvent $event,
        PendingEvent $envelope,
    ): void {
        $tenantId = $envelope->metadata->get('tenant_id');
        $correlationId = $envelope->metadata->get('correlation_id');

        $this->logger->info('Student subscribed', [
            'tenant_id' => $tenantId,
            'correlation_id' => $correlationId,
            'student_id' => $event->studentId,
        ]);

        $this->notifier->send($event->studentId, $tenantId);
    }
}
```

Queries can also filter events based on metadata:

```php
use Backslash\EventStore\Query\EventClass;
use Backslash\EventStore\Query\Metadata;
use Backslash\EventStore\Query\Query;

// Load only events for a specific tenant
$query = new Query(
    EventClass::in(CourseDefinedEvent::class),
    Metadata::is('tenant_id', $currentTenantId),
);
```

A query that filters on metadata also protects it: the events a model records must carry the same value, or
`storeChanges()` refuses them. A provider that sets the tenant of every new event keeps them covered.

## Best practices

**Compose providers by decoration.** Give each concern its own provider, and wrap them around `EmptyMetadataProvider`.

**Inject services as dependencies when needed.** If the provider requires contextual information, pass services like
authentication, tenant management, or correlation tracking as constructor dependencies rather than accessing global
state.

**Put domain information in the payload, not in metadata.** Event payloads describe what happened; metadata is for
technical concerns like tenant context, user information, or correlation IDs.

**Avoid sensitive data.** Metadata is stored and potentially logged; avoid adding passwords, tokens, or other sensitive
information unless absolutely required.

**Keep providers fast.** The provider runs for every new event; avoid expensive operations like database queries or
external API calls.

---
