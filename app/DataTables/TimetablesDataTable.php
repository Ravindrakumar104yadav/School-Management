<?php

namespace App\DataTables;

use App\Models\Timetable;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class TimetablesDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))->addColumn('class_name', fn (Timetable $t) => $t->schoolClass->name)->addColumn('section_name', fn (Timetable $t) => $t->section->name)->addColumn('subject_name', fn (Timetable $t) => $t->subject->name)->addColumn('teacher_name', fn (Timetable $t) => $t->teacher?->full_name ?? '—')->editColumn('day_of_week', fn (Timetable $t) => ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$t->day_of_week])->addColumn('actions', fn (Timetable $t) => '<a class="text-indigo-700" href="'.e(route('academic.timetables.edit', $t)).'">Edit</a>')->rawColumns(['actions']);
    }

    public function query(Timetable $m): QueryBuilder
    {
        return $m->newQuery()->with(['schoolClass', 'section', 'subject', 'academicSession', 'teacher']);
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()->setTableId('academic-timetables-table')->columns($this->getColumns())->minifiedAjax()->orderBy(3, 'asc')->orderBy(4, 'asc');
    }

    public function getColumns(): array
    {
        return [Column::make('academicSession.name')->title('Session'), Column::make('class_name')->name('schoolClass.name')->title('Class'), Column::make('section_name')->name('section.name')->title('Section'), Column::make('day_of_week')->title('Day'), Column::make('start_time')->title('Start'), Column::make('end_time')->title('End'), Column::make('subject_name')->name('subject.name')->title('Subject'), Column::make('teacher_name')->name('teacher.first_name')->title('Teacher'), Column::computed('actions')->title('Actions')->searchable(false)->orderable(false)];
    }

    protected function filename(): string
    {
        return 'Timetable_'.date('YmdHis');
    }
}
