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

In your Exporter class add a tail dependency for the "sty" entity of the style service. 

```php

public function init(): void
{
    global $DIC;
    ...
    $this->content_style_domain = $DIC
        ->contentStyle()
        ->domain();
}

public function getXmlExportTailDependencies(
    string $a_entity,
    string $a_target_release,
    array $a_ids
): array {
    $res = array();

    ...

    $style_ids = array();
    foreach ($a_ids as $id) {
        $style_id = $this->content_style_domain->styleForObjId((int) $id)->getExportStyleId();
        if ($style_id > 0) {
            $style_ids[] = $style_id;
        }
    }
    if (count($style_ids)) {
        $res[] = array(
            "component" => "components/ILIAS/Style",
            "entity" => "sty",
            "ids" => $style_ids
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

- When a repository object's effective style ID is not `0`, its export must include that style and the usage information linking it to the object, including selected global styles and styles applied through global default or fixed settings.
- When exporting a container package (e.g. a course), each content style referenced by multiple included objects must be exported only once, together with the usage information for all referencing objects in the package.
- When importing a repository object, styles used by that object and included in the package must be assigned to it, with the imported repository object as their owning object (`style_data.owner_obj`), even if they were global styles in the source installation.
- When importing a package in which multiple repository objects reference the same content style, each referencing object included in the import must receive a separate copy of that style and become its owner; each object's usage must point to its own copy.
- Repository-object imports must not create or modify global content styles (`owner_obj = 0`); only direct style imports in the content style administration may do so.






