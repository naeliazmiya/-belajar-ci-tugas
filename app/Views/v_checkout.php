<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<div class="row">
    <div class="col-lg-6">
        <?= form_open('buy', 'class="row g-3"') ?>
        <?= form_hidden('username', session()->get('username')) ?>
        <?= form_input([
            'type' => 'hidden',
            'name' => 'total_harga',
            'id' => 'total_harga',
            'value' => ''
        ]) ?>

        <div class="col-12">
            <label for="nama" class="form-label">Nama</label>
            <input type="text" class="form-control" id="nama" value="<?php echo session()->get('username'); ?>" readonly>
        </div>

        <div class="col-12">
            <label for="alamat" class="form-label">Alamat</label>
            <input type="text" class="form-control" id="alamat" name="alamat" required>
        </div>

        <div class="col-12">
            <label for="kelurahan" class="form-label">Kelurahan / Kecamatan</label>
            <select class="form-control" id="kelurahan" name="kelurahan" style="width: 100%;" required></select>
        </div>

        <div class="col-12">
            <label for="layanan" class="form-label">Layanan</label>
            <select class="form-control" id="layanan" name="layanan" style="width: 100%;" required></select>
        </div>

        <div class="col-12">
            <label for="ongkir" class="form-label">Ongkir</label>
            <input type="text" class="form-control" id="ongkir" name="ongkir" readonly>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="col-12">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Harga</th>
                        <th scope="col">Jumlah</th>
                        <th scope="col">Sub Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($items)) : ?>
                        <?php foreach ($items as $index => $item) : ?>
                            <tr>
                                <td><?php echo $item['name'] ?></td>
                                <td><?php echo number_to_currency($item['price'], 'IDR') ?></td>
                                <td><?php echo $item['qty'] ?></td>
                                <td><?php echo number_to_currency($item['price'] * $item['qty'], 'IDR') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <tr>
                        <td colspan="2"></td>
                        <td>Subtotal</td>
                        <td><?php echo number_to_currency($total, 'IDR') ?></td>
                    </tr>
                    <tr>
                        <td colspan="2"></td>
                        <td><strong>Total</strong></td>
                        <td>
                            <strong><span id="total"><?php echo number_to_currency($total, 'IDR') ?></span></strong>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="text-center mt-3">
            <button type="submit" class="btn btn-primary">Buat Pesanan</button>
        </div>
        <?= form_close() ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    var total_belanja = <?= $total ?>;

    // Jalankan hitung total di awal muat halaman
    hitungTotal();

    $('#kelurahan').select2({
        placeholder: 'Ketik minimal 3 huruf nama kelurahan/kecamatan...',
        minimumInputLength: 3,
        allowClear: true,
        ajax: {
            url: '<?= base_url('get-location') ?>',
            dataType: 'json',
            delay: 500, // Dipercepat dari 1500 agar tidak terasa macet
            data: function(params) {
                return {
                    search: params.term
                };
            },
            processResults: function(data) {
                console.log("Data dari Server:", data);
                
                // Antisipasi jika data kosong agar JS tidak error
                if (!data || data.length === 0) {
                    return { results: [] };
                }

                return {
                    results: data.map(function(item) {
                        return {
                            id: item.id,
                            text: item.label
                        };
                    })
                };
            },
            cache: true
        }
    });

    // Event ketika Kelurahan dipilih
    $("#kelurahan").on('change', function() {
        var id_kelurahan = $(this).val();
        $("#layanan").empty();
        hitungTotal(); // Reset total ongkir jadi 0 dulu

        if (!id_kelurahan) return;

        $.ajax({
            url: "<?= site_url('get-cost') ?>",
            type: 'GET',
            data: { 'destination': id_kelurahan },
            dataType: 'json',
            success: function(data) {
                if(data && data.length > 0) {
                    $("#layanan").append($('<option>', {
                        value: '',
                        text: '-- Pilih Layanan Kurir --'
                    }));
                    
                    data.forEach(function(item) {
                        var text = item["description"] + " (" + item["service"] + ") : estimasi " + item["etd"] + " hari";
                        $("#layanan").append($('<option>', {
                            value: item["cost"],
                            text: text
                        }));
                    });
                } else {
                    $("#layanan").append($('<option>', {
                        value: '',
                        text: 'Layanan tidak tersedia'
                    }));
                }
                hitungTotal();
            },
            error: function() {
                alert('Gagal mengambil data ongkos kirim.');
            }
        });
    });

    // Event ketika Layanan Kurir dipilih
    $("#layanan").on('change', function() {
        hitungTotal();
    });

    function hitungTotal() {
        // Ambil nilai dari select #layanan, jika kosong set ke 0
        var valLayanan = $("#layanan").val();
        var ongkir = valLayanan ? parseInt(valLayanan) : 0;
        
        var totalAkhir = ongkir + total_belanja;

        // Tampilkan nominal ongkir di input form
        $("#ongkir").val(ongkir);

        // Ubah tampilan total belanja menggunakan formatter bawaan browser (IDR)
        $("#total").html(
            "IDR " + totalAkhir.toLocaleString('id-ID')
        );

        // Masukkan nilai total akhir ke input hidden
        $("#total_harga").val(totalAkhir);
    }
});
</script>
<?= $this->endSection() ?>