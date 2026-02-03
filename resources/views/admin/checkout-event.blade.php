@extends('admin.template.master')
@section('title')
    Data Checkout event | {{ config('app.name') }}
@endsection
@section('invoice-active')
    bg-gray-200 text-blue-600 font-semibold
@endsection
@section('addCss')
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.5/css/jquery.dataTables.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.5.0/Chart.min.js"></script>
@endsection
@section('content')
    <section class="p-4 bg-white rounded-xl lg:p-5 mb-5 shadow-lg">
        <div class="mb-5 flex justify-between items-center">
            <p class="text-xl font-bold">Data Checkout Event</p>
        </div>
        <div class="relative overflow-x-auto shadow-md sm:rounded-lg">
            <div class="pb-4 bg-white">
                <form method="GET" action="{{ route('adminCheckoutEvent') }}">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari berdasarkan order Id" class="border rounded-lg px-3 py-2">
                    <button type="submit" class="bg-blue-500 text-white px-3 py-2 rounded-lg">Cari</button>
                </form>
            </div>
            <table id="eventTable" class="w-full text-sm text-left rtl:text-right text-gray-500">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3">Order ID</th>
                        <th scope="col" class="px-6 py-3">Pelanggan</th>
                        <th scope="col" class="px-6 py-3">Event</th>
                        <th scope="col" class="px-6 py-3">Status</th>
                        <th scope="col" class="px-6 py-3">Tanggal</th>
                        <th scope="col" class="px-6 py-3">Total</th>
                        <th scope="col" class="px-6 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($checkouts as $checkout)
                        <tr class="bg-white border-b border-gray-200 hover:bg-gray-50">
                            <td class="px-6 py-3">{{ $checkout->id }}</td>
                            <td class="px-6 py-3">{{ $checkout->pelanggan->nama }}</td>
                            <td class="px-6 py-3">{{ $checkout->event->nama }}</td>
                            <td class="px-6 py-3">{{ $checkout->status }}</td>
                            <td class="px-6 py-3">{{ $checkout->updated_at->translatedFormat('d F Y H:i') }} WIB</td>
                            <td class="px-6 py-3">Rp{{ number_format($checkout->total, 0, ',', '.') }}</td>
                            <td class="px-6 py-3"><button type="button"
                                    data-modal-target="edit-checkout{{ $checkout->id }}"
                                    data-modal-toggle="edit-checkout{{ $checkout->id }}"
                                    class="px-4 py-2 text-sm font-medium text-white bg-blue-700 border border-blue-700 rounded-s-lg hover:bg-blue-900 focus:z-10 focus:ring-2 focus:ring-blue-500 focus:bg-blue-900 focus:text-white">
                                    View
                                </button></td>
                        </tr>
                    @endforeach
                    @foreach ($checkouts as $checkout)
                        <div id="edit-checkout{{ $checkout->id }}" aria-hidden="true"
                            class="hidden overflow-y-auto overflow-x-hidden fixed  bg-gray-900 bg-opacity-50 top-0 right-0 left-0 z-[100] justify-center items-center w-full md:inset-0 h-screen">
                            <div class="relative p-4 w-full max-w-2xl max-h-full">
                                <!-- Modal content -->
                                <div class="relative bg-white rounded-lg shadow-sm">
                                    <!-- Modal header -->
                                    <div
                                        class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                                        <h3 class="text-xl font-semibold text-gray-900">
                                            View Data
                                        </h3>
                                        <button type="button"
                                            class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center"
                                            data-modal-hide="edit-checkout{{ $checkout->id }}">
                                            <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                                fill="none" viewBox="0 0 14 14">
                                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                                    stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                                            </svg>
                                            <span class="sr-only">Close modal</span>
                                        </button>
                                    </div>
                                    <form action="{{ route('admin.update-checkout', ['id' => $checkout->id]) }}"
                                        method="post">
                                        @csrf
                                        @method('PUT')
                                        <!-- Modal body -->
                                        <div class="p-4 md:p-5 space-y-4">
                                            <div>
                                                <label for="status"
                                                    class="block text-sm font-medium text-gray-700">Status</label>
                                                <select id="status" name="status"
                                                    class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                                                    <option value="pending"
                                                        {{ $checkout->status == 'pending' ? 'selected' : '' }}>
                                                        Pending</option>
                                                    <option value="cancelled"
                                                        {{ $checkout->status == 'cancelled' ? 'selected' : '' }}>
                                                        Cancelled</option>
                                                    <option value="failed"
                                                        {{ $checkout->status == 'failed' ? 'selected' : '' }}>
                                                        Failed</option>
                                                    <option value="paid"
                                                        {{ $checkout->status == 'paid' ? 'selected' : '' }}>
                                                        Paid</option>
                                                </select>
                                            </div>
                                        </div>
                                        <!-- Modal footer -->
                                        <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b">
                                            <button type="submit"
                                                class="py-2.5 px-5 ms-3 text-sm font-medium focus:outline-none bg-blue-500 text-white rounded-lg border border-blue-700 hover:bg-blue-700 hover:text-white focus:z-10 focus:ring-4 focus:ring-blue-300">Edit</button>
                                            <button data-modal-hide="edit-checkout{{ $checkout->id }}" type="button"
                                                class="py-2.5 px-5 ms-3 text-sm font-medium focus:outline-none bg-blue-500 text-white rounded-lg border border-blue-700 hover:bg-blue-700 hover:text-white focus:z-10 focus:ring-4 focus:ring-blue-300">Tutup</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="my-5">
            {{ $checkouts->onEachSide(1)->links('pagination::tailwind') }}
        </div>
    </section>
@endsection
@section('addJs')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- DataTables JS -->
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- DataTables JS -->
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/vfs_fonts.js"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.dataTables.min.css" />

    <script>
        $(document).ready(function() {
            $('#example').DataTable({
                lengthMenu: [
                    [10, 25, 50, 75, 100],
                    [10, 25, 50, 75, 100]
                ], // Dua array untuk nilai dan tampilan
                dom: 'lBfrtip', // Pastikan 'l' (length menu) ada dalam DOM
                buttons: [{
                        extend: 'csv',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    },
                    {
                        extend: 'excel',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    },
                    {
                        extend: 'print',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    }
                ],
            });
        });
    </script>
    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '{{ session('success') }}',
                showConfirmButton: false,
                timer: 3000 // Auto close setelah 3 detik
            });
        </script>
    @endif
    @if ($errors->any())
        <script>
            // Ambil semua error
            let errorMessages = "<ul class='list-disc text-left'>";
            @foreach ($errors->all() as $error)
                errorMessages += "<li>{{ $error }}</li>";
            @endforeach
            errorMessages += "</ul>";

            // Tampilkan semua error menggunakan SweetAlert
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                html: errorMessages, // Menggunakan `html` untuk tampilan list
                showConfirmButton: true,
            });
        </script>
    @endif
    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: '{{ session('error') }}',
                showConfirmButton: true
            });
        </script>
    @endif
@endsection
