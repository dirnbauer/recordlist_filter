..  _development-events:

======
Events
======

The add-on :ref:`premium-presets` extends the editor through three PSR-14
events. They are also available to your own extension.

:php:`ModifyEditorAttributesEvent`
    Add attributes to the editor element before it is rendered.

:php:`ModifyEditorAssetsEvent`
    Replace the JavaScript module of the editor and add stylesheets. The
    replacement imports :file:`filter-editor-element.js` and extends the class
    :js:`RecordlistFilterEditor`.

:php:`ModifyStoredFilterEvent`
    Change the normalized filter before it is stored for the backend user.
