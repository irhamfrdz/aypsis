<?php

namespace App\Services;

use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AttendanceRecapEmployees
{
    /** Read-only employee projection. Negative IDs keep non-employee statistics separate. */
    public static function query(): Builder
    {
        $columns = Schema::getColumnListing('karyawans');
        $nonColumns = Schema::getColumnListing('karyawan_tidak_tetaps');
        $grammar = DB::connection()->getQueryGrammar();
        $non = DB::table('karyawan_tidak_tetaps');
        foreach ($columns as $column) {
            $alias = $grammar->wrap($column);
            $source = $column === 'grup' ? 'group' : $column;
            if ($column === 'id') {
                $expression = '-id';
            } elseif (in_array($source, $nonColumns, true)) {
                $expression = $grammar->wrap($source);
            } else {
                $expression = 'NULL';
            }
            $non->selectRaw($expression.' as '.$alias);
        }

        $non->selectRaw(in_array('sub_group', $nonColumns, true)
            ? $grammar->wrap('sub_group').' as recap_sub_group' : 'NULL as recap_sub_group');
        $employees = DB::table('karyawans')->select($columns)->selectRaw('NULL as recap_sub_group');

        return Karyawan::query()->fromSub($employees->unionAll($non), 'karyawans');
    }
}
