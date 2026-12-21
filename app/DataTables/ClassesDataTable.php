<?php

namespace App\DataTables;

use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class ClassesDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))->addColumn('sections_count', fn (SchoolClass $c) => $c->sections_count)->addColumn('actions', fn (SchoolClass $c) => '<a class="text-indigo-700" href="'.e(route('academic.classes.edit', $c)).'">Edit</a> · <a class="text-indigo-700" href="'.e(route('academic.classes.subjects.edit', $c)).'">Subjects</a>')->rawColumns(['actions']);
    }

    public function query(SchoolClass $m): QueryBuilder
    {
        return $m->newQuery()->withCount('sections');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()->setTableId('academic-classes-table')->columns($this->getColumns())->minifiedAjax()->orderBy(0, 'asc');
    }

    public function getColumns(): array
    {
        return [Column::make('sort_order')->title('#'), Column::make('name')->title('Class'), Column::make('short_name')->title('Short name'), Column::make('sections_count')->title('Sections')->searchable(false), Column::make('is_active')->title('Active')->searchable(false), Column::computed('actions')->title('Actions')->searchable(false)->orderable(false)];
    }

    protected function filename(): string
    {
        return 'Classes_'.date('YmdHis');
    }
}
