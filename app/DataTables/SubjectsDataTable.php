<?php

namespace App\DataTables;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class SubjectsDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))->addColumn('classes_count', fn (Subject $s) => $s->class_subjects_count)->addColumn('actions', fn (Subject $s) => '<a class="text-indigo-700" href="'.e(route('academic.subjects.edit', $s)).'">Edit</a>')->rawColumns(['actions']);
    }

    public function query(Subject $m): QueryBuilder
    {
        return $m->newQuery()->withCount('classSubjects');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()->setTableId('academic-subjects-table')->columns($this->getColumns())->minifiedAjax()->orderBy(0, 'asc');
    }

    public function getColumns(): array
    {
        return [Column::make('name')->title('Subject'), Column::make('code')->title('Code'), Column::make('classes_count')->name('class_subjects_count')->title('Classes')->searchable(false), Column::make('is_active')->title('Active')->searchable(false), Column::computed('actions')->title('Actions')->searchable(false)->orderable(false)];
    }

    protected function filename(): string
    {
        return 'Subjects_'.date('YmdHis');
    }
}
