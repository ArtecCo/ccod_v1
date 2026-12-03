<div class="ccod-pdf-header">
    <table>
        <tr>
            <td style="width: 48%;">
                @if ($logoDataUri)
                    <img class="ccod-pdf-header-logo" src="{{ $logoDataUri }}" alt="{{ $brandName }}">
                @else
                    <span class="ccod-pdf-header-brand">{{ $brandName }}</span>
                @endif
            </td>
            <td class="ccod-pdf-header-title">
                {{ $documentTitle }}
            </td>
        </tr>
    </table>
</div>
