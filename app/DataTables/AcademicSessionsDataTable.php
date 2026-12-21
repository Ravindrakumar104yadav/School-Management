<?php

namespace App\DataTables;

use App\Models\AcademicSession;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class AcademicSessionsDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))->addColumn('status_label', fn (AcademicSession $s) => $s->is_active ? 'Active' : 'Inactive')->addColumn('actions', fn (AcademicSession $s) => '<a class="text-indigo-700" href="'.e(route('academic.sessions.edit', $s)).'">Edit</a> '.($s->is_active ? '' : '<form class="inline" method="POST" action="'.e(route('academic.sessions.activate', $s)).'">'.csrf_field().'<input type="hidden" name="_method" value="PATCH"><button class="ml-2 text-indigo-700">Make active</button></form>'))->rawColumns(['actions']);
    }

    public function query(AcademicSession $model): QueryBuilder
    {
        return $model->newQuery();
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()->setTableId('academic-sessions-table')->columns($this->getColumns())->minifiedAjax()->orderBy(1, 'desc');
    }

    public function getColumns(): array
    {
        return [Column::make('name')->title('Session'), Column::make('start_date')->title('Starts'), Column::make('end_date')->title('Ends'), Column::make('status_label')->name('is_active')->title('Status')->searchable(false), Column::computed('actions')->title('Actions')->searchable(false)->orderable(false)];
    }

    protected function filename(): string
    {
        return 'AcademicSessions_'.date('YmdHis');
    }
}
