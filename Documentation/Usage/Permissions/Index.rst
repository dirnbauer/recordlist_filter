..  _usage-permissions:

===========
Permissions
===========

The filter offers a field only if the user may see it:

*   the user may read the table (:php:`tables_select`),
*   the field is part of the form of at least one record type,
*   an exclude field is allowed for one of the user groups,
*   the target table of a relation may be read.

These checks run every time a filter is applied. A stored rule that does not
fit the permissions of the current user is dropped.
