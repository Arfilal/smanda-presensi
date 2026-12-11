<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul ?? 'Daftar Hadir Siswa' }}</title>
    <style>
        body { font-family: Calibri, Arial, sans-serif; font-size: 11px; color: #000; }
        .judul { text-align: center; font-weight: bold; font-size: 14px; margin: 2px 0; }
        .blok { page-break-after: always; }
        .blok:last-child { page-break-after: auto; }
        table { border-collapse: collapse; margin: 8px 0 20px 0; }
        th, td { border: 1px solid #000; padding: 2px 4px; text-align: center; }
        th.nama, td.nama { text-align: left; }
        .libur { background-color: #808080; }
    </style>
</head>
<body>
@foreach($blocks as $block)
    <div class="blok">
        <div class="judul">DAFTAR HADIR SISWA KELAS {{ strtoupper($block['kelas']) }}</div>
        <div class="judul">TAHUN PELAJARAN {{ $tahunPelajaran }}</div>
        <div class="judul">BULAN {{ $judulBulan }}</div>
        <table>
            <thead>
                <tr>
                    <th rowspan="2">No<br>Urut</th>
                    <th rowspan="2">No<br>Induk</th>
                    <th rowspan="2">NAMA</th>
                    <th rowspan="2">JK</th>
                    <th colspan="{{ count($block['hari']) }}">TANGGAL</th>
                    <th colspan="3">KET</th>
                </tr>
                <tr>
                    @foreach($block['hari'] as $hari)
                        <th>{{ $hari }}</th>
                    @endforeach
                    <th>S</th>
                    <th>I</th>
                    <th>A</th>
                </tr>
            </thead>
            <tbody>
                @foreach($block['baris'] as $baris)
                    <tr>
                        <td>{{ $baris['no_urut'] }}</td>
                        <td>{{ $baris['nisn'] }}</td>
                        <td class="nama">{{ $baris['nama'] }}</td>
                        <td>{{ $baris['jk'] }}</td>
                        @foreach($baris['sel'] as $sel)
                            <td @if($sel['libur']) class="libur" @endif>{{ $sel['kode'] }}</td>
                        @endforeach
                        <td>{{ $baris['ket']['S'] ?: '' }}</td>
                        <td>{{ $baris['ket']['I'] ?: '' }}</td>
                        <td>{{ $baris['ket']['A'] ?: '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endforeach
</body>
</html>
