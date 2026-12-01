{{-- Empty-state row for tables.
     Usage: <x-table-empty :colspan="6">No students found.</x-table-empty>
--}}
@props(['colspan' => 1])
<tr>
    <td colspan="{{ $colspan }}" class="text-center text-muted py-5 erp-table-empty">
        <i class="bi bi-inbox d-block fs-3 mb-2 opacity-50" aria-hidden="true"></i>
        {{ $slot }}
    </td>
</tr>
