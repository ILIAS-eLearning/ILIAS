<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

declare(strict_types=1);

namespace ILIAS\UI\Implementation\Component\Table;

use ILIAS\UI\Implementation\Render\AbstractComponentRenderer;
use ILIAS\UI\Implementation\Render\ResourceRegistry;
use ILIAS\UI\Renderer as RendererInterface;
use ILIAS\UI\Component;
use ILIAS\UI\Implementation\Render\Template;
use ILIAS\Data\Order;
use ILIAS\Data\URI;
use ILIAS\UI\Implementation\Component\Table\Action\Action;
use ILIAS\UI\Implementation\Component\Input\ViewControl\Pagination;
use ILIAS\UI\Implementation\Component\Input\NameSource;
use ILIAS\UI\Component\Table\DataRetrievalWithHeaderSummary;
use ILIAS\Data\Text\WordOnlyMarkdown;

class Renderer extends AbstractComponentRenderer
{
    /**
     * @inheritdoc
     */
    public function render(Component\Component $component, RendererInterface $default_renderer): string
    {
        if ($component instanceof Component\Table\Presentation) {
            return $this->renderPresentationTable($component, $default_renderer);
        }
        if ($component instanceof Component\Table\PresentationRow) {
            return $this->renderPresentationRow($component, $default_renderer);
        }
        if ($component instanceof Component\Table\Data) {
            return $this->renderDataTable($component, $default_renderer);
        }
        if ($component instanceof Component\Table\DataRow
            && !$component instanceof Component\Table\OrderingRow
        ) {
            return $this->renderDataRow($component, $default_renderer);
        }
        if ($component instanceof Component\Table\SummaryRow) {
            return $this->renderSummaryRow($component, $default_renderer);
        }
        if ($component instanceof Component\Table\Ordering) {
            return $this->renderOrderingTable($component, $default_renderer);
        }
        if ($component instanceof Component\Table\OrderingRow) {
            return $this->renderOrderingRow($component, $default_renderer);
        }
        $this->cannotHandleComponent($component);
    }

    protected function renderPresentationTable(
        Component\Table\Presentation $component,
        RendererInterface $default_renderer
    ): string {
        $tpl = $this->getTemplate("tpl.presentationtable.html", true, true);
        $tpl->setVariable("TITLE", $component->getTitle());
        $expcollapsebtns = [];
        if ($sig_ta = $component->getExpandCollapseAllSignal()) {
            $sig_ta_expand = clone $sig_ta;
            $sig_ta_expand->addOption('expand', true);
            $expcollapsebtns[] = $this->getUIFactory()->button()
                ->standard($this->txt('presentation_table_expand'), '')
                ->withOnClick($sig_ta_expand);
            $sig_ta_collapse = clone $sig_ta;
            $sig_ta_collapse->addOption('expand', false);
            $expcollapsebtns[] = $this->getUIFactory()->button()
                ->standard($this->txt('presentation_table_collapse'), '')
                ->withOnClick($sig_ta_collapse);
            $component = $component->withAdditionalOnLoadCode(
                static fn($id) => "
                    il.UI.table.presentation.init('{$id}');
                    $(document).on('$sig_ta', function(event, signal_data) { il.UI.table.presentation.get('$id').expandAll(signal_data); return false; });
                    "
            );
        }

        $tpl->setVariable("EXPANDCOLLAPSEALL", $default_renderer->render($expcollapsebtns));

        $vcs = $component->getViewControls();
        if ($vcs) {
            $tpl->setVariable("VC", $default_renderer->render($vcs));
        }

        $id = $this->bindJavaScript($component);
        $tpl->setVariable("ID", $id);

        $row_mapping = $component->getRowMapping();
        $data = $component->getData();
        $component_id = $id;

        if (empty($data)) {
            $this->renderEmptyPresentationRow($tpl, $default_renderer, $this->txt('ui_table_no_records'));
            return $tpl->get();
        }

        foreach ($data as $record) {
            $row = $row_mapping(
                new PresentationRow($component->getSignalGenerator(), $component_id),
                $record,
                $this->getUIFactory(),
                $component->getEnvironment()
            );

            $tpl->setCurrentBlock("row");
            $tpl->setVariable("ROW", $default_renderer->render($row));
            $tpl->parseCurrentBlock();
        }

        return $tpl->get();
    }

    protected function renderPresentationRow(
        Component\Table\PresentationRow $component,
        RendererInterface $default_renderer
    ): string {
        $f = $this->getUIFactory();
        $tpl = $this->getTemplate("tpl.presentationrow.html", true, true);

        $component = $this->registerSignals($component->withResetSignals());
        $sig_show = $component->getShowSignal();
        $sig_hide = $component->getCloseSignal();
        $sig_toggle = $component->getToggleSignal();
        $id = $this->bindJavaScript($component);

        $expander = $f->button()->shy('', '')->withSymbol($f->symbol()->glyph()->expand())
            ->withOnClick($sig_show);
        $collapser = $f->button()->shy('', '')->withSymbol($f->symbol()->glyph()->collapse())
            ->withOnClick($sig_hide);
        $shy_expander = $f->button()->shy($this->txt("presentation_table_more"), "")
            ->withOnClick($sig_show);

        $tpl->setVariable("ID", $id);
        $tpl->setVariable("EXPANDER", $default_renderer->render($expander));
        $tpl->setVariable("COLLAPSER", $default_renderer->render($collapser));
        $tpl->setVariable("SHY_EXPANDER", $default_renderer->render($shy_expander));

        if ($symbol = $component->getLeadingSymbol()) {
            $tpl->setVariable("SYMBOL", $default_renderer->render($symbol));
        }
        $tpl->setVariable("HEADLINE", $component->getHeadline());
        $tpl->setVariable("TOGGLE_SIGNAL", $sig_toggle);
        $subheadline = $component->getSubheadline();
        if ($subheadline) {
            $tpl->setVariable("SUBHEADLINE", $subheadline);
        }

        foreach ($component->getTags() as $tag) {
            $tpl->setCurrentBlock("tag");
            $tpl->setVariable("TAG", $default_renderer->render($tag));
            $tpl->parseCurrentBlock();
        }

        foreach ($component->getImportantFields() as $label => $value) {
            $tpl->setCurrentBlock("important_field");
            if (is_string($label)) {
                $tpl->setVariable("IMPORTANT_FIELD_LABEL", $label);
            }
            $tpl->setVariable("IMPORTANT_FIELD_VALUE", $value);
            $tpl->parseCurrentBlock();
        }

        $tpl->setVariable("DESCLIST", $default_renderer->render($component->getContent()));

        $further_fields_headline = $component->getFurtherFieldsHeadline();
        $further_fields = $component->getFurtherFields();

        if (count($further_fields) > 0) {
            $tpl->touchBlock("has_further_fields");

            if ($further_fields_headline) {
                $tpl->setVariable("FURTHER_FIELDS_HEADLINE", $further_fields_headline);
            }

            foreach ($further_fields as $label => $value) {
                $tpl->setCurrentBlock("further_field");
                if (is_string($label)) {
                    $tpl->setVariable("FIELD_LABEL", $label);
                }
                $tpl->setVariable("FIELD_VALUE", $value);
                $tpl->parseCurrentBlock();
            }
        }

        $action = $component->getAction();
        if (!is_null($action)) {
            $tpl->setCurrentBlock("button");
            $tpl->setVariable("BUTTON", $default_renderer->render($action));
            $tpl->parseCurrentBlock();
        }

        return $tpl->get();
    }

    public function renderDataTable(Component\Table\Data $component, RendererInterface $default_renderer): string
    {
        $tpl = $this->getTemplate("tpl.datatable.html", true, true);
        $component = $this->registerActions($component);

        [$component, $view_controls] = $component->applyViewControls(
            $component->getFilter(),
            $component->getAdditionalParameters()
        );

        $data_retrieval = $component->getDataRetrieval();
        $rows = $data_retrieval->getRows(
            $component->getRowBuilder(),
            array_keys($component->getVisibleColumns()),
            $component->getRange(),
            $component->getOrder(),
            $component->getAdditionalViewControlData(),
            $component->getFilter(),
            $component->getAdditionalParameters()
        );

        // these column counts and index numbers are meant for aria attributes in the html tpl
        $compensate_col_index = 1; // aria-colindex expects counting to start with 1, not 0
        if ($component->hasMultiActions()) { // adds column with checkbox before first data column which is numbered 1.
            $compensate_col_index += 1;
        }
        $compensate_col_count = 0; // count starts with 1, only needs to be compensated for special columns
        if ($component->hasMultiActions()) {
            $compensate_col_count += 1;
        }
        if ($component->hasSingleActions()) { // adds column with action dropdown at the very end
            $compensate_col_count += 1;
        }

        $id = $this->bindJavaScript($component);
        $tpl->setVariable('ID', $id);
        $tpl->setVariable('TITLE', $component->getTitle());
        $tpl->setVariable('COL_COUNT', (string) $component->getColumnCount() + $compensate_col_count);
        $tpl->setVariable('VIEW_CONTROLS', $default_renderer->render($view_controls));

        $sortation_signal = null;
        // if the generator is empty, and thus invalid, we render an empty row.
        if (!$rows->valid()) {
            $this->renderFullWidthDataCell($component, $tpl, $this->txt('ui_table_no_records'));
        } else {
            $this->renderActionsHeader($default_renderer, $component, $tpl, $compensate_col_count);
            $this->appendTableRows($tpl, $rows, $default_renderer);

            if ($component->hasMultiActions()) {
                $multi_actions = $component->getMultiActions();
                $modal = $this->buildMultiActionsAllObjectsModal($multi_actions, $id);
                $multi_actions_dropdown = $this->buildMultiActionsDropdown(
                    $multi_actions,
                    $component->getMultiActionSignal(),
                    $modal->getShowSignal()
                );
                $multi_action_col_span = count($component->getVisibleColumns()) + $compensate_col_count;
                $tpl->setVariable('MULTI_ACTION_SPAN', (string) $multi_action_col_span);
                $tpl->setVariable('MULTI_ACTION_TRIGGERER', $default_renderer->render($multi_actions_dropdown));
                $tpl->setVariable('MULTI_ACTION_ALL_MODAL', $default_renderer->render($modal));
                $tpl->setVariable('MULTI_ACTION_WARNING', $default_renderer->render($this->getUrlTooLongWarning()));
                $tpl->setVariable('MULTI_ACTION_WARNING_BUTTON_CLOSE_LABEL', $this->txt('datatable_close_warning'));
            }

            $sortation_view_control = array_filter(
                $view_controls->getInputs(),
                static fn($i): bool => $i instanceof Component\Input\ViewControl\Sortation
            );
            if ($sortation_view_control) {
                $sortation_signal = array_shift($sortation_view_control)->getInternalSignal();
                $sortation_signal->addOption('parent_container', $id);
            }
        }

        $header_summary = [];
        if ($data_retrieval instanceof DataRetrievalWithHeaderSummary) {
            $header_summary = $data_retrieval->getHeaderSummary(
                $this->getDataFactory(),
                array_keys($component->getVisibleColumns()),
                $component->getFilter(),
                $component->getAdditionalParameters()
            );
        }
        $this->renderTableHeader($default_renderer, $component, $tpl, $sortation_signal, $compensate_col_index, $header_summary);
        return $tpl->get();
    }

    protected function renderTableHeader(
        RendererInterface $default_renderer,
        Component\Table\Data $component,
        Template $tpl,
        ?Component\Signal $sortation_signal,
        int $compensate_col_index,
        array $header_summary
    ): void {
        $order = $component->getOrder();
        $glyph_factory = $this->getUIFactory()->symbol()->glyph();
        $sort_col = key($order->get());
        $sort_direction = current($order->get());
        $columns = $component->getVisibleColumns();

        foreach ($columns as $col_id => $col) {
            $param_sort_direction = Order::ASC;
            $col_title = $col->getTitle();
            if ($col_id === $sort_col) {
                if ($sort_direction === Order::ASC) {
                    $sortation = "ascending"; // aria-sort should not be translated and always be in English
                    $param_sort_direction = Order::DESC;
                }
                if ($sort_direction === Order::DESC) {
                    $sortation = "descending"; // aria-sort should not be translated and always be in English
                    $param_sort_direction = Order::ASC;
                }
            }

            $tpl->setCurrentBlock('header_cell');

            $tpl->setVariable('COL_INDEX', (string) $col->getIndex() + $compensate_col_index);

            if ($col->isSortable() && !is_null($sortation_signal)) {
                $sort_signal = clone $sortation_signal;
                $sort_signal->addOption('value', "$col_id:$param_sort_direction");
                $col_title = $default_renderer->render(
                    $this->getUIFactory()->button()->shy($col_title, $sort_signal)
                );

                if ($col_id === $sort_col) {
                    $sortation_glyph = $this->getUIFactory()->button()->shy('', '')
                          ->withSymbol(
                              $sort_direction === Order::ASC ?
                                  $glyph_factory->sortAscending() :
                                  $glyph_factory->sortDescending()
                          )
                          ->withOnClick($sort_signal);
                    $tpl->setVariable('COL_SORTATION', $sortation);
                    $tpl->setVariable('COL_SORTATION_GLYPH', $default_renderer->render($sortation_glyph));
                }
            }

            $tpl->setVariable('COL_TITLE', $col_title);
            $tpl->setVariable('COL_TYPE', strtolower($col->getType()));
            $tpl->parseCurrentBlock();

            if ($header_summary !== []) {
                $tpl->setCurrentBlock('header_summary_cell');
                $tpl->setVariable(
                    'SUMMARY_CELL_CONTENT',
                    array_key_exists($col_id, $header_summary) ? $header_summary[$col_id]->toHTML() : ''
                );
                $tpl->parseCurrentBlock();
            }
        }
    }

    protected function renderActionsHeader(
        RendererInterface $default_renderer,
        Component\Table\Table $component,
        Template $tpl,
        int $compensate_col_count,
    ): void {
        $has_summary = $component instanceof Data
            && $component->getDataRetrieval() instanceof DataRetrievalWithHeaderSummary;
        if ($component->hasSingleActions()) {
            $tpl->setVariable('COL_INDEX_ACTION', (string) $component->getColumnCount() + $compensate_col_count);
            $tpl->setVariable('COL_TITLE_ACTION', $this->txt('actions'));
            if ($has_summary) {
                $tpl->touchBlock('header_summary_singleact');
            }
        }

        if ($component->hasMultiActions()) {
            $f = $this->getUIFactory();
            $glyph_factory = $f->symbol()->glyph();
            $signal = $component->getSelectionSignal();
            $sig_all = clone $signal;
            $sig_all->addOption('select', true);
            $select_all = $f->button()->shy('', '')
                  ->withSymbol($glyph_factory->add())
                  ->withOnClick($sig_all);
            $signal->addOption('select', false);
            $select_none = $f->button()->shy('', '')
                   ->withSymbol($glyph_factory->close())
                   ->withOnClick($signal);
            $tpl->setVariable('SELECTION_CONTROL_SELECT', $default_renderer->render($select_all));
            $tpl->setVariable('SELECTION_CONTROL_DESELECT', $default_renderer->render($select_none));
            if ($has_summary) {
                $tpl->touchBlock('header_summary_multiact');
            }
        }

        if ($component instanceof Component\Table\Ordering) {
            if (!$component->isOrderingDisabled() && !$component->hasMultiActions()) {
                $tpl->touchBlock('header_rowselection_cell');
            }
        }
    }

    /**
     * Renders a full-width cell with a single message within, indication there is no
     * data to display. This is achieved using a <td> colspan attribute.
     */
    protected function renderFullWidthDataCell(Component\Table\Data $component, Template $tpl, string $content): void
    {
        $cell_tpl = $this->getTemplate('tpl.datacell.html', true, true);
        $cell_tpl->setCurrentBlock('cell');
        $cell_tpl->setVariable('CELL_CONTENT', $content);
        $cell_tpl->setVariable('COL_SPAN', count($component->getVisibleColumns()));
        $cell_tpl->setVariable('COL_TYPE', 'full-width');
        $cell_tpl->setVariable('COL_INDEX', '1');
        $cell_tpl->parseCurrentBlock();

        $tpl->setCurrentBlock('row');
        $tpl->setVariable('ALTERNATION', 'even');
        $tpl->setVariable('CELLS', $cell_tpl->get());
        $tpl->parseCurrentBlock();
    }

    protected function registerActions(Component\Table\Table $component): Component\Table\Table
    {
        $opt_action_id = Action::OPT_ACTIONID;
        $opt_row_id = Action::OPT_ROWID;

        if ($component->hasMultiActions()) {
            $component = $component->withAdditionalOnLoadCode(
                static fn($id): string => "il.UI.table.data.get('{$id}').selectAll(false);"
            );
        }

        $actions = [];
        foreach ($component->getAllActions() as $action_id => $action) {
            $component = $component->withAdditionalOnLoadCode($this->getActionRegistration((string) $action_id, $action));
            if ($action->isAsync()) {
                $signal = clone $component->getAsyncActionSignal();
                $signal->addOption(Action::OPT_ACTIONID, $action_id);
                $action = $action->withSignalTarget($signal);
            }
            $actions[$action_id] = $action;
        }
        $component = $component->withActions($actions);

        $component = $component
            ->withAdditionalOnLoadCode(
                static fn($id): string =>
                    "il.UI.table.data.init('{$id}','{$opt_action_id}','{$opt_row_id}');"
            )
            ->withAdditionalOnLoadCode($this->getAsyncActionHandler($component->getAsyncActionSignal()))
            ->withAdditionalOnLoadCode($this->getMultiActionHandler($component->getMultiActionSignal()))
            ->withAdditionalOnLoadCode($this->getSelectionHandler($component->getSelectionSignal()));

        return $component;
    }

    protected function appendTableRows(
        Template $tpl,
        \Generator|array $rows,
        RendererInterface $default_renderer
    ): void {
        $alternate = 'even';
        foreach ($rows as $row) {
            $row_contents = $default_renderer->render($row);
            $alternate = ($alternate === 'odd') ? 'even' : 'odd';
            $tpl->setCurrentBlock('row');
            $tpl->setVariable('ALTERNATION', $alternate);
            $tpl->setVariable('CELLS', $row_contents);
            $tpl->parseCurrentBlock();
        }
    }

    protected function renderEmptyPresentationRow(Template $tpl, RendererInterface $default_renderer, string $content): void
    {
        $row_tpl = $this->getTemplate('tpl.presentationrow_empty.html', true, true);
        $row_tpl->setVariable('CONTENT', $content);
        $tpl->setVariable('ROW', $row_tpl->get());
    }

    /**
     * @param array<string, Action> $actions
     */
    protected function buildMultiActionsAllObjectsModal(
        array $actions,
        string $table_id
    ): \ILIAS\UI\Component\Modal\RoundTrip {
        $f = $this->getUIFactory();

        $msg = $f->messageBox()->confirmation($this->txt('datatable_multiactionmodal_msg'));

        $select = $f->input()->field()->select(
            $this->txt('datatable_multiactionmodal_actionlabel'),
            array_map(
                static fn($action): string => $action->getLabel(),
                $actions
            ),
            ""
        )->withRequired(true);
        $submit = $f->button()->primary($this->txt('datatable_multiactionmodal_apply'), '')
            ->withOnLoadCode(
                static fn($id): string => "$('#{$id}').click(function() { il.UI.table.data.get('{$table_id}').doActionForAll(this); return false; });"
            );
        $modal = $f->modal()
            ->roundtrip($this->txt('datatable_multiactionmodal_title'), [$msg, $select])
            ->withActionButtons([$submit]);
        return $modal;
    }

    protected function getUrlTooLongWarning(): \ILIAS\UI\Component\MessageBox\MessageBox
    {
        $f = $this->getUIFactory();
        return $f->messageBox()->failure($this->txt('warning_url_too_long_msg'));
    }

    /**
     * @param array<string, Action> $actions
     */
    protected function buildMultiActionsDropdown(
        array $actions,
        Component\Signal $action_signal,
        Component\Signal $modal_signal,
    ): ?\ILIAS\UI\Component\Dropdown\Dropdown {
        if ($actions === []) {
            return null;
        }
        $f = $this->getUIFactory();
        $glyph = $f->symbol()->glyph()->bulletlist();
        $buttons = [];
        $all_obj_buttons = [];
        foreach ($actions as $action_id => $act) {
            $signal = clone $action_signal;
            $signal->addOption(Action::OPT_ACTIONID, $action_id);
            $buttons[] = $f->button()->shy($act->getLabel(), $signal);
        }

        $buttons[] = $f->divider()->horizontal();
        $buttons[] = $f->button()->shy($this->txt('datatable_multiactionmodal_listentry'), '#')->withOnClick($modal_signal);

        return $f->dropdown()->standard($buttons)->withLabel($this->txt('datatable_multiaction_label'));
    }

    protected function getAsyncActionHandler(Component\Signal $action_signal): \Closure
    {
        return static function ($id) use ($action_signal): string {
            return "
                $(document).on('{$action_signal}', function(event, signal_data) {
                    il.UI.table.data.get('{$id}').doSingleAction(signal_data);
                    return false;
                });";
        };
    }
    protected function getMultiActionHandler(Component\Signal $action_signal): \Closure
    {
        return static function ($id) use ($action_signal): string {
            return "
                $(document).on('{$action_signal}', function(event, signal_data) {
                    il.UI.table.data.get('{$id}').doMultiAction(signal_data);
                    return false;
                });";
        };
    }

    protected function getSelectionHandler(Component\Signal $selection_signal): \Closure
    {
        return static function ($id) use ($selection_signal): string {
            return "
                $(document).on('{$selection_signal}', function(event, signal_data) {
                    il.UI.table.data.get('{$id}').selectAll(signal_data.options.select);
                    return false;
                });
            ";
        };
    }

    protected function getActionRegistration(
        string $action_id,
        Action $action
    ): \Closure {
        $async = $action->isAsync() ? 'true' : 'false';
        $url_builder_js = $action->getURLBuilderJS();
        $tokens_js = $action->getURLBuilderTokensJS();

        return static function ($id) use ($action_id, $async, $url_builder_js, $tokens_js): string {
            return "
                il.UI.table.data.get('{$id}').registerAction('{$action_id}', {$async}, {$url_builder_js}, {$tokens_js});
            ";
        };
    }

    public function renderDataRow(Component\Table\DataRow $component, RendererInterface $default_renderer): string
    {
        $cell_tpl = $this->getTemplate("tpl.datacell.html", true, true);
        $this->fillCells($component, $cell_tpl, $default_renderer);
        $this->fillActions($component, $cell_tpl, $default_renderer);
        return $cell_tpl->get();
    }

    public function renderSummaryRow(Component\Table\SummaryRow $component, RendererInterface $default_renderer): string
    {
        $cell_tpl = $this->getTemplate("tpl.summarycell.html", true, true);
        $this->fillCells($component, $cell_tpl, $default_renderer);
        if ($component->tableHasMultiActions()) {
            $cell_tpl->touchBlock('rowselection_cell');
        }
        if ($component->tableHasSingleActions()) {
            $cell_tpl->touchBlock('rowaction_cell');
        }
        return $cell_tpl->get();
    }


    public function renderOrderingRow(Component\Table\OrderingRow $component, RendererInterface $default_renderer): string
    {
        $cell_tpl = $this->getTemplate("tpl.orderingcell.html", true, true);
        $this->fillCells($component, $cell_tpl, $default_renderer);
        $this->fillActions($component, $cell_tpl, $default_renderer);

        if ($component->isOrderingDisabled()) {
            return $cell_tpl->get();
        }

        $namesource = new class () implements NameSource {
            public function getNewName(): string
            {
                return '';
            }
            public function getNewDedicatedName(string $dedicated_name): string
            {
                return $dedicated_name;
            }
        };

        $numeric_label = $this->txt("ui_table_order");
        $input = $this->getUIFactory()->input()->field()->numeric($numeric_label)
            ->withDedicatedName($component->getId())
            ->withNameFrom($namesource)
            ->withValue($component->getPosition() * 10);
        $cell_tpl->setVariable('ORDER_INPUT', $default_renderer->render($input));

        $drag_handle = $this->getUIFactory()->symbol()->glyph()->dragHandle();
        $drag_handle = $default_renderer->render($drag_handle);
        $cell_tpl->setVariable('DRAG_HANDLE', $drag_handle);
        return $cell_tpl->get();
    }


    protected function fillCells(
        Component\Table\DataRow|Component\Table\SummaryRow $row,
        Template $cell_tpl,
        RendererInterface $default_renderer
    ) {
        $cols = $row->getColumns();
        foreach ($cols as $col_id => $column) {
            if ($column->isHighlighted()) {
                $cell_tpl->touchBlock('highlighted');
            }
            $cell_tpl->setCurrentBlock('cell');
            $cell_tpl->setVariable('COL_TYPE', strtolower($column->getType()));
            $cell_content = $row->getCellContent($col_id);
            if ($cell_content instanceof Component\Component) {
                $cell_content = $default_renderer->render($cell_content);
            }
            if ($cell_content instanceof WordOnlyMarkdown) {
                $cell_content = $cell_content->toHTML();
            }
            $cell_tpl->setVariable('CELL_CONTENT', $cell_content);
            $cell_tpl->setVariable('CELL_COL_TITLE', $row->getColumns()[$col_id]->getTitle());
            $cell_tpl->parseCurrentBlock();
        }
    }

    protected function fillActions(
        Component\Table\DataRow|Component\Table\SummaryRow $row,
        Template $cell_tpl,
        RendererInterface $default_renderer
    ) {
        if ($row->tableHasMultiActions()) {
            $cell_tpl->setVariable('ROW_ID', $row->getId());
        }
        if ($row->tableHasSingleActions()) {
            $row_actions_dropdown = $this->getSingleActionsForRow(
                $row->getId(),
                $row->getActions()
            );
            $cell_tpl->setVariable('ACTION_CONTENT', $default_renderer->render($row_actions_dropdown));
        }
    }

    /**
     * @param array<string, Action> $actions
     */
    protected function getSingleActionsForRow(string $row_id, array $actions): \ILIAS\UI\Component\Dropdown\Standard
    {
        $f = $this->getUIFactory();
        $buttons = [];
        foreach ($actions as $act) {
            $act = $act->withRowId($row_id);
            $target = $act->getTarget();
            if ($target instanceof URI) {
                $target = (string) $target;
            }
            $buttons[] = $f->button()->shy($act->getLabel(), $target);
        }
        return $f->dropdown()->standard($buttons);
    }


    public function renderOrderingTable(Component\Table\Ordering $component, RendererInterface $default_renderer): string
    {
        $tpl = $this->getTemplate("tpl.orderingtable.html", true, true);
        $component = $this->registerActions($component);

        [$component, $view_controls] = $component->applyViewControls();

        $rows = $component->getDataBinding()->getRows(
            $component->getRowBuilder(),
            array_keys($component->getVisibleColumns()),
        );


        if (!$component->isOrderingDisabled()) {
            $component = $component->withAdditionalOnLoadCode(
                static fn($id): string => "il.UI.table.ordering.init('{$id}');"
            );
        }

        // these column counts and index numbers are meant for aria attributes in the html tpl
        $compensate_col_index = 1; // aria-colindex expects counting to start with 1, not 0
        // for column with checkbox and/or drag handle before first data column which is numbered 1.
        if ($component->hasMultiActions() || !$component->isOrderingDisabled()) {
            $compensate_col_index += 1; // checkbox & drag handle
        }
        if (!$component->isOrderingDisabled()) {
            $compensate_col_index += 1; // Position input
        }

        $compensate_col_count = 0; // count starts with 1, only needs to be compensated for special columns
        if ($component->hasMultiActions() || !$component->isOrderingDisabled()) {
            $compensate_col_count += 1; // checkbox & drag handle
        }
        if (!$component->isOrderingDisabled()) {
            $compensate_col_count += 1; // Position input
        }
        if ($component->hasSingleActions()) { // adds column with action dropdown at the very end
            $compensate_col_count += 1;
        }

        $tableid = $this->bindJavaScript($component) ?? $this->createId();

        if (!$component->isOrderingDisabled()) {
            $submit = $this->getUIFactory()->button()->standard($this->txt('sorting_save'), "")
                ->withOnLoadCode(static fn($id) => "document.getElementById('$id').addEventListener('click',
                    function() {document.querySelector('#$tableid form.c-table-ordering__form').submit();return false;});");

            $tpl->setVariable('FORM_BUTTONS', $default_renderer->render($submit));
            $tpl->setVariable('POS_INPUT_TITLE', $this->txt('table_posinput_col_title'));

        }

        $tpl->setVariable('ID', $tableid);
        $tpl->setVariable('TARGET_URL', $component->getTargetURL() ? $component->getTargetURL()->__toString() : '#');
        $tpl->setVariable('TITLE', $component->getTitle());
        $tpl->setVariable('COL_COUNT', (string) $component->getColumnCount() + $compensate_col_count);
        $tpl->setVariable('VIEW_CONTROLS', $default_renderer->render($view_controls));

        $columns = $component->getVisibleColumns();
        foreach ($columns as $col_id => $col) {
            $col_title = $col->getTitle();
            $tpl->setCurrentBlock('header_cell');
            $tpl->setVariable('COL_INDEX', (string) $col->getIndex() + $compensate_col_index);
            $tpl->setVariable('COL_TITLE', $col_title);
            $tpl->setVariable('COL_TYPE', strtolower($col->getType()));
            $tpl->parseCurrentBlock();
        }

        $rows = iterator_to_array($rows);
        $r = [];
        foreach ($rows as $idx => $row) {
            $r[] = $row
                ->withPosition($idx + 1)
                ->withOrderingDisabled($component->isOrderingDisabled());
        }

        $this->renderActionsHeader($default_renderer, $component, $tpl, $compensate_col_count);
        $this->appendTableRows($tpl, $r, $default_renderer);

        if ($component->hasMultiActions()) {
            $multi_actions = $component->getMultiActions();
            $modal = $this->buildMultiActionsAllObjectsModal($multi_actions, $tableid);
            $multi_actions_dropdown = $this->buildMultiActionsDropdown(
                $multi_actions,
                $component->getMultiActionSignal(),
                $modal->getShowSignal()
            );

            $tpl->setVariable('MULTI_ACTION_TRIGGERER', $default_renderer->render($multi_actions_dropdown));
            $tpl->setVariable('MULTI_ACTION_ALL_MODAL', $default_renderer->render($modal));
            $tpl->setVariable('MULTI_ACTION_WARNING', $default_renderer->render($this->getUrlTooLongWarning()));
            $tpl->setVariable('MULTI_ACTION_WARNING_BUTTON_CLOSE_LABEL', $this->txt('datatable_close_warning'));
        }
        if ($component->hasMultiActions() || !$component->isOrderingDisabled()) {
            $multi_action_col_span = count($component->getVisibleColumns()) + $compensate_col_count;
            $tpl->setVariable('MULTI_ACTION_SPAN', (string) $multi_action_col_span);
        }

        return $tpl->get();
    }

    /**
     * @inheritdoc
     */
    public function registerResources(ResourceRegistry $registry): void
    {
        parent::registerResources($registry);
        $registry->register('assets/js/table.min.js');
        $registry->register('assets/js/modal.min.js');
    }

    protected function registerSignals(Component\Table\PresentationRow $component): Component\JavaScriptBindable
    {
        $show = $component->getShowSignal();
        $close = $component->getCloseSignal();
        $toggle = $component->getToggleSignal();
        $table_id = $component->getTableId();
        return $component->withAdditionalOnLoadCode(
            static fn($id): string =>
            "$(document).on('$show', function() { il.UI.table.presentation.get('$table_id').expandRow('$id'); return false; });" .
            "$(document).on('$close', function() { il.UI.table.presentation.get('$table_id').collapseRow('$id'); return false; });" .
            "$(document).on('$toggle', function() { il.UI.table.presentation.get('$table_id').toggleRow('$id'); return false; });"
        );
    }
}
