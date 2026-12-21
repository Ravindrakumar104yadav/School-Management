<?php

namespace App\DataTables;

use App\Models\Section;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class SectionsDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))->addColumn('class_name', fn (Section $s) => $s->schoolClass->name)->addColumn('actions', fn (Section $s) => '<a class="text-indigo-700" href="'.e(route('academic.sections.edit', $s)).'">Edit</a>')->rawColumns(['actions']);
    }

    public function query(Section $m): QueryBuilder
    {
        return $m->newQuery()->with('schoolClass');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()->setTableId('academic-sections-table')->columns($this->getColumns())->minifiedAjax()->orderBy(0, 'asc');
    }

    public function getColumns(): array
    {
        return [Column::make('class_name')->name('schoolClass.name')->title('Class'), Column::make('name')->title('Section'), Column::make('capacity')->title('Capacity'), Column::make('room_number')->title('Room'), Column::make('is_active')->title('Active')->searchable(false), Column::computed('actions')->title('Actions')->searchable(false)->orderable(false)];
    }

    protected function filename(): string
    {
        return 'Sections_'.date('YmdHis');
    }
}
