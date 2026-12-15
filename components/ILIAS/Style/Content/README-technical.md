# Using Content Styles

Content styles are used for page editor content. Repository objects can use their own content style.

## Integrating content style settings

The GUI class providing the style settings for an object is called `ilObjectContentStyleSettingsGUI`. An instance for a repository object is retrieved via `$DIC->contentStyle()->gui()->objectSettingsGUIForRefId(...)`.

Here is an example how to integrate this GUI class in tabs. This is usally used, if the repository item has multiple pages and provides on location for the style settings (e.g. learning modules, wiki, ...).

```php

public function __construct()
{
    $this->content_style_gui = $DIC->contentStyle()->gui();
}

protected function setSettingsSubTabs(): void
{
    $this->tabs_gui->addSubTab(
        "style",
        $this->lng->txt("obj_sty"),
        $this->ctrl->getLinkTargetByClass("ilobjectcontentstylesettingsgui", "")
    );
}

```

If a repository object has only one page, the settings can be integrated into the derived page GUI class directly, to extend the page editor internal action dropdown. This alternative is used e.g. for container pages:

```php
class ilContainerPageGUI extends ilPageObjectGUI
{
    public function getAdditionalPageActions(): array
    {
        $items[] = $ui->factory()->link()->standard(
            $lng->txt("obj_sty"),
            $ctrl->getLinkTargetByClass([
                ilRepositoryGUI::class,
                "ilObj" . $class . "GUI",
                ilObjectContentStyleSettingsGUI::class
            ], "")
        );
        return $items;
    }
}
```

Either way you need to forward commands in your executeCommand method.

```php

/**
 * @ilCtrl_Calls ilObj...GUI: ilObjectContentStyleSettingsGUI
 */
 
public function __construct()
{
    $this->content_style_gui = $DIC->contentStyle()->gui();
}

public function executeCommand(): void
{
    switch ($next_class) {
        case strtolower(ilObjectContentStyleSettingsGUI::class):
             $settings_gui = $this->content_style_gui
                        ->objectSettingsGUIForRefId(
                            null,
                            $this->object->getRefId()
                        );
            $this->ctrl->forwardCommand($settings_gui);
            break;
    }
}

```



## Add content style css to the output

This will add the correct content css to the output and take global settings like global default or globally forced content styles into account.

```php

$this->content_style_gui = $DIC->contentStyle()->gui();

$main_tpl = $DIC->ui()->mainTemplate();

$this->content_style_gui->addCss(
    $main_tpl,
    $this->object->getRefId()
);

```

## Getting the effective style ID

The effective style ID for a repository object depends on the local and global settings. Global default or globally forced content styles are taken into account.

```php

$content_style_domain = $DIC->contentStyle()->domain();
$effective_style_id = $content_style_domain->styleForRefId($this->object->getRefId())->getEffectiveStyleId();

```

## Cloning

When a repository object is cloned, the content style settings need to be cloned as well.

```php

$content_style_domain = $DIC->contentStyle()->domain();
$content_style_domain->styleForRefId($this->object->getRefId())->cloneTo($new_obj->getId());

```

## Exporting

In your Exporter class add a tail dependency for the `object_style` entity of the style service, passing repository object IDs. The style service exports the effective style and its usage for each object.

```php

public function getXmlExportTailDependencies(
    string $a_entity,
    string $a_target_release,
    array $a_ids
): array {
    $res = array();

    ...

    if (count($a_ids)) {
        $res[] = array(
            "component" => "components/ILIAS/Style",
            "entity" => "object_style",
            "ids" => $a_ids
        );
    }

    ...

    return $res;
}


```

To connect an exported style back to your object on import, the style component needs the following mapping being available:

What the style object calls:

```php
  $obj_id = (int) $a_mapping->getMapping("components/ILIAS/ILIASObject", "obj", $a_rec["ObjId"]);
```

What you need to call when creating your new main object on import:

```php
  $a_mapping->addMapping("components/ILIAS/ILIASObject", "obj", $a_rec["Id"], $newObj->getId());
```

## Repository-object storage, ownership and transfer

Wiki and learning-module pages use object-level style settings; container-page settings are exposed from the page action menu, but in all cases the style assignment belongs to the repository object.

| Stored value | Meaning and export/import implication |
|---|---|
| `style_usage.obj_id` / `style_id` | Maps a repository object ID to its selected style object ID; `sty_usage` transfers this relation and import remaps both IDs. |
| `style_data.id` / `owner_obj` | Identifies the style and its owning repository object (not a user or reference ID); schema `10.0` exports and remaps `OwnerObj`, while older schemas omit it and imports infer ownership from usage. |
| `style_data.owner_obj = 0` | A global content style configured in the content style administration and selectable by repository objects, without a repository-object owner. |
| Container-owned style | A reusable container style remains owned by that container, and descendants can select it only when the container shares its styles; their selection is still stored separately in `style_usage`. |
| Effective style | Export uses the effective style, which may differ from the stored assignment because a global fixed style overrides it or a global default is used when no valid selectable/owned style remains. |

### Business rules (expected behaviour)

- Imports assume that distinct repository objects in an export have distinct object IDs, as they do within the same source installation.
- When a repository object's effective style ID is not `0`, its export must include that style and the usage information linking it to the object, including selected global styles and styles applied through global default or fixed settings. (see docu.ilias.de/go/wiki/wpage_8327_1357)
- Since export does not pass reference IDs, a selected container-shared style is exported if it is effective at any reference of the object; this heuristic may select a style that is not effective at the exported location.
- A container export (e.g. a course) may contain multiple copies of a content style referenced by included objects.
- When importing a repository object, styles used by that object and included in the package must be assigned to it, with the imported repository object as their owning object (`style_data.owner_obj`), even if they were global styles in the source installation.
- When importing a package in which multiple repository objects reference the same content style, each referencing object included in the import must receive a separate copy of that style and become its owner; each object's usage must point to its own copy.
- Repository-object imports must not create or modify global content styles (`owner_obj = 0`); only direct style imports in the content style administration may do so.






