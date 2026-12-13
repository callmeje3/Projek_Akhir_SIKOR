@if (session('success') || session('error'))
    <x-toast>
        @if (session('success'))
            <x-alert variant="success" dismissible data-toast class="pointer-events-auto shadow-lg">
                {{ session('success') }}
            </x-alert>
        @endif

        @if (session('error'))
            <x-alert variant="error" dismissible data-toast class="pointer-events-auto shadow-lg">
                {{ session('error') }}
            </x-alert>
        @endif
    </x-toast>
@endif

@if ($errors->any())
    <x-alert variant="error" title="Periksa kembali data yang diisi." class="mb-5">
        <ul class="list-disc space-y-1 pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-alert>
@endif
