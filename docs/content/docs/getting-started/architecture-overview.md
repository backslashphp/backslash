---
title: "Architecture Overview"
weight: 2
---

Backslash is designed around the core principles of event sourcing and CQRS. Its modular, lightweight, and
framework-agnostic architecture allows for gradual adoption or integration into existing systems.

**Core components** are provided by Backslash and handle the infrastructure behind event sourcing and CQRS.

**Application components** are written by the developer to implement use cases and domain behavior.

| Component                 | Core | Application | Role                                                                                     |
|---------------------------|:----:|:-----------:|------------------------------------------------------------------------------------------|
| Events                    |      |      ✓      | Represent facts that have occurred within the system.                                    |
| Models                    |      |      ✓      | Replay events to hold current state and make decisions that record new events.           |
| Queries                   |      |      ✓      | Select the past events relevant to a decision.                                           |
| `EventStore`              |  ✓   |             | Loads models, stores their changes, publishes new events and reads committed events.     |
| Event store adapters      |  ✓   |             | Store events as an append-only, queryable log (SQLite or in memory).                     |
| `EventNameMapper`         |  ✓   |             | Converts event classes to stored event names and back.                                   |
| Metadata providers        |  ✓   |      ✓      | Provide the metadata of each new event, such as a correlation ID or a tenant.            |
| `EventBus`                |  ✓   |             | Delivers published events to event handlers.                                             |
| Event handlers            |      |      ✓      | Respond to events to update projections or trigger side effects.                         |
| Projections               |      |      ✓      | Read-optimized views of the system's current state.                                      |
| `ProjectionStore`         |  ✓   |             | Persists and retrieves projections (SQLite or in memory).                                |
| Commands                  |      |      ✓      | Express an intention or request to perform an operation on the system.                   |
| Command handlers          |      |      ✓      | Contain the logic to process commands and update the system accordingly.                 |
| `CommandDispatcher`              |  ✓   |             | Routes commands to their respective handlers.                                            |
| `Serializer`              |  ✓   |             | Handles the serialization and deserialization of events and projections.                 |
| Middlewares               |  ✓   |      ✓      | Add custom logic around the operations of core components.                               |
| `Testing` helpers         |  ✓   |             | Provide PHPUnit helpers to test models and use cases.                                    |
| Model and use case tests  |      |      ✓      | Check decisions of models, and complete use cases from the command to the projections.  |

## Understanding how it works

Backslash separates write operations (commands) from read operations (queries) using the CQRS pattern. The write side
and read side operate independently, connected only through events.

### Write side flow

When you execute a command, here's what happens:

1. **Command dispatch**: The `CommandDispatcher` receives a command and routes it to the registered command handler
2. **Query building**: The handler builds a query to select the events the decision depends on
3. **Model loading**: The `EventStore` reads the matching events, creates the model and replays the events into it
4. **Business decision**: The model executes business logic and records new events
5. **Coverage check**: The `EventStore` checks that every new event matches the query the model was loaded with
6. **Event persistence**: The `EventStore` appends the new events, unless an event matching the query was stored since
   the model was loaded
7. **Event publishing**: The new events are published to the `EventBus`

### Read side flow

When events are published, the read side reacts:

1. **Event notification**: The `EventBus` delivers events to subscribed event handlers
2. **Projection update**: Event handlers load projections from the `ProjectionStore`
3. **State modification**: Projections are updated based on event data
4. **Projection persistence**: Updated projections are stored back to the `ProjectionStore`

This separation ensures that complex business rules don't complicate queries, and query optimization doesn't constrain
domain logic.

## Extensibility

Backslash provides two mechanisms for extending functionality:

**Middlewares** wrap core operations (command dispatch, model loading and storage, event publishing, projection
updates) to add cross-cutting concerns like logging, validation, or transactions.

**Metadata providers** give each new event its metadata when a model records it, such as a correlation ID, the current
user or a tenant.

## Handling concurrency

Backslash uses optimistic concurrency control. When a model is loaded, the `EventStore` remembers the query and the
position of the last event in the whole event store. When the model's changes are stored, the append is conditional:
it fails if an event matching the query was stored after that position. In that case, nothing is written and a
`ConcurrencyException` is thrown, allowing you to retry the operation with the latest state.

Because the condition is the query itself, two decisions conflict only when they depend on the same events. Unrelated
decisions never block each other, even when they write at the same time.

## What's not included

Backslash focuses exclusively on event sourcing and CQRS infrastructure. It intentionally does not provide:

- HTTP routing or web framework components
- User interface frameworks or templating
- Process managers or sagas for long-running workflows
- Asynchronous consumers and checkpoint storage (the event store provides the reads they need)
- Message queue integration (though you can add this via middleware)
- Authentication or authorization mechanisms
- Database migration tools

These concerns are best handled by your chosen framework or dedicated libraries, allowing Backslash to remain
framework-agnostic and focused on its core purpose.

---
