<div class="page-header">
    <table>
        <tr>
            <td class="logo-cell">
                <img class="logo" src="{{ $logoPath }}" alt="{{ $brandName }}">
            </td>
            <td class="brand-cell">Consolidated Cloud Ops Dashboard</td>
        </tr>
    </table>
</div>
<div class="footer">
    System generated report
    @if($showPageNumber ?? true)
        <span class="right">Page <span class="page-number"></span></span>
    @endif
</div>