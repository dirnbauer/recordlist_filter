..  _development-handlers:

==============
Field handlers
==============

Every kind of field has a handler. A handler implements
:php:`GeorgRinger\\RecordlistFilter\\Filter\\Handler\\FieldHandler` and is
tagged :yaml:`recordlist_filter.field_handler`, which happens automatically
through autoconfiguration.

:php:`supports()`
    Decides if the handler is responsible for a field of the schema. The first
    handler that supports a field wins, so handlers must exclude each other.

:php:`describe()`
    Describes the field for the editor. Return :php:`null` if the field cannot
    be filtered after all.

:php:`build()`
    Turns a rule into an expression. Pass all values as named parameters.
    Return :php:`null` to ignore the rule.

A handler never decides what a user may see. That is checked before, in
:php:`FieldAccess`.
