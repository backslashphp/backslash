---
title: "Reading the Event Store"
weight: 7
---

Models read the event store through `loadModel()`. Other components, such as reports, exports or asynchronous
consumers, read the committed events directly with `fetch()`.

## Understanding event envelopes

An event travels in an envelope that grows as it goes through the system:

| Envelope         | Content                                         | Received by                                    |
|------------------|-------------------------------------------------|------------------------------------------------|
| `NewEvent`       | event, metadata                                 | the event store, from a model's `getChanges()` |
| `PendingEvent`   | event, metadata, time it was stored             | event handlers                                 |
| `SequencedEvent` | event, metadata, time, position in the store    | readers of committed events                    |

Each envelope exposes its content as public readonly properties:

```php
$event->event;          // EventInterface
$event->metadata;       // Metadata
$event->time;           // DateTimeImmutable, PendingEvent and SequencedEvent
$event->position;       // SequencePosition, SequencedEvent only
$event->position->value // int
```

The time of an event is the time its decision was stored, given by the event store's clock: every event of a decision
has the same time.

Positions are assigned by the event store when the events are committed. They increase with each event, across the
whole event store, but are not guaranteed to be consecutive. Event handlers run before the commit, so they receive
`PendingEvent` envelopes, without position.

## Fetching committed events

`fetch()` returns the committed events matching a selection, as a `SequencedEvents` collection:

```php
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\ReadOptions;

// Every event of a course, in order
$events = $eventStore->fetch(new Query(Identifier::is('courseId', $courseId)));

foreach ($events as $event) {
    echo $event->position->value . ': ' . $event->event::class . PHP_EOL;
}

$events->count();   // number of events
$events->first();   // first SequencedEvent, or null
$events->last();    // last SequencedEvent, or null
$events->isEmpty();
```

Without options, `fetch()` returns every matching event, from the oldest to the most recent. `ReadOptions` changes the
starting point, the direction and the number of events:

```php
// The 500 events after position 1200, in order
$page = $eventStore->fetch(new AllEvents(), ReadOptions::forward(afterSequence: new SequencePosition(1200), limit: 500));

// The most recent event of a student
$latest = $eventStore->fetch($query, ReadOptions::backwards(limit: 1))->first();
```

`afterSequence` is exclusive: pass the position of the last event already processed.

## Consuming events after the commit

A consumer that must run outside the request, such as a projection updated in the background, a notification sent by
email or an export to another system, reads the event store after the commit instead of subscribing to the
`EventBus`. It keeps the position of the last event it processed, its checkpoint, and asks for the following events:

```php
$checkpoint = $checkpointStore->load('mailer'); // SequencePosition, 0 at the start

$page = $eventStore->fetch(
    new Query(EventClass::in(StudentSubscribedToCourseEvent::class)),
    ReadOptions::forward(afterSequence: $checkpoint, limit: 100),
);

foreach ($page as $event) {
    $mailer->sendConfirmation($event->event);
    $checkpointStore->save('mailer', $event->position);
}
```

Backslash provides the reads, but not the checkpoint storage or the consumer loop: their form depends on the
application (cron job, worker, message queue, error handling).

To go through every event of a selection, for example to rebuild projections, use `inspect()` (see
[Rebuilding Projections](/docs/maintenance/rebuilding-projections/)).

---
