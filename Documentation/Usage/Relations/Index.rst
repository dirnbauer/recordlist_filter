..  _usage-relations:

=========
Relations
=========

For a relation field the operators :guilabel:`has` and :guilabel:`has not`
take a record, :guilabel:`is empty` and :guilabel:`is not empty` need no
value, and the count operators compare the number of related items.

Inline records and files are checked against the child records that exist, not
against the counter stored in the parent record.

..  figure:: ../../Images/FilterEditorRelation.png
    :alt: A rule on the field Group with the operator has and a list of groups
    :zoom: lightbox
    :class: with-border with-shadow

    Find website users that have a given group.

..  figure:: ../../Images/FilterEditorCount.png
    :alt: A rule on the field Profile picture with the operator count greater than 3
    :zoom: lightbox
    :class: with-border with-shadow

    Find website users with more than three profile pictures.
