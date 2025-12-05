<?php
session_start();
include 'koneksi.php';

// --- CEK KEAMANAN AKSES ---
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'mahasiswa') { 
    header("Location: index.php"); 
    exit; 
}

// Ambil data profil mahasiswa yang sedang login
$data = get_user_data($conn, $_SESSION['user_id'], 'mahasiswa');
$nim = $data['nim'];

// ==========================================
// BAGIAN 1: LOGIKA BACKEND (PHP)
// ==========================================

// A. LOGIKA AMBIL KRS
// Mahasiswa memilih mata kuliah untuk diambil semester ini
if (isset($_POST['ambil_krs'])) {
    $mk_id = $_POST['mk_id'];
    
    // Cek apakah mata kuliah sudah diambil sebelumnya?
    $cek = mysqli_query($conn, "SELECT * FROM nilai WHERE mahasiswa_nim='$nim' AND mata_kuliah_id='$mk_id'");
    
    if(mysqli_num_rows($cek) == 0) {
        // Masukkan data ke tabel nilai dengan nilai 0 (Default)
        // Ini menandakan mahasiswa 'mengontrak' mata kuliah tersebut
        $q_insert = "INSERT INTO nilai (mahasiswa_nim, mata_kuliah_id, tugas, uts, uas, nilai_akhir) 
                     VALUES ('$nim', '$mk_id', 0, 0, 0, '-')";
        mysqli_query($conn, $q_insert);
    }
    header("Location: ?page=krs");
}

// B. LOGIKA BATALKAN KRS
// Mahasiswa menghapus mata kuliah yang sudah diambil
if (isset($_GET['batalkan_mk'])) {
    $mk_id = $_GET['batalkan_mk'];
    mysqli_query($conn, "DELETE FROM nilai WHERE mahasiswa_nim='$nim' AND mata_kuliah_id='$mk_id'");
    header("Location: ?page=krs");
}

// C. LOGIKA UPLOAD TUGAS
// Fitur untuk mengirim file tugas ke server
if (isset($_POST['upload_tugas'])) {
    $tugas_id = $_POST['tugas_id'];
    
    // Ambil info file
    $filename   = $_FILES['file_tugas']['name'];
    $temp_file  = $_FILES['file_tugas']['tmp_name'];
    $file_ext   = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    // Validasi ekstensi file yang diperbolehkan
    $allowed_ext = array("pdf", "doc", "docx", "zip", "jpg", "png");
    
    if(in_array($file_ext, $allowed_ext)) {
        // Ganti nama file agar unik (Format: NIM_IDTugas_AngkaAcak.ext)
        $new_filename = $nim . "_" . $tugas_id . "_" . rand(100,999) . "." . $file_ext;
        $target_dir = "uploads/"; 
        
        // Buat folder 'uploads' otomatis jika belum ada
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $target_path = $target_dir . $new_filename;

        // Pindahkan file dari temp ke folder tujuan
        if (move_uploaded_file($temp_file, $target_path)) {
            // Cek apakah mahasiswa ini update tugas (revisi) atau baru upload?
            $cek_submit = mysqli_query($conn, "SELECT * FROM submission_tugas WHERE tugas_id='$tugas_id' AND mahasiswa_nim='$nim'");
            
            if(mysqli_num_rows($cek_submit) > 0) {
                // Update data lama
                $query = "UPDATE submission_tugas SET file_path='$target_path', submitted_at=NOW() WHERE tugas_id='$tugas_id' AND mahasiswa_nim='$nim'";
            } else {
                // Insert data baru
                $query = "INSERT INTO submission_tugas (tugas_id, mahasiswa_nim, file_path) VALUES ('$tugas_id', '$nim', '$target_path')";
            }

            if(mysqli_query($conn, $query)){
                echo "<script>alert('Tugas Berhasil Dikirim!'); window.location='?page=tugas';</script>";
            } else {
                echo "<script>alert('Gagal menyimpan ke database!');</script>";
            }
        } else {
            echo "<script>alert('Gagal Upload File ke Folder!');</script>";
        }
    } else {
        echo "<script>alert('Format file tidak diizinkan! Hanya PDF, DOC, ZIP, JPG, PNG.');</script>";
    }
}

// Menentukan halaman aktif (Default: dashboard)
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SIA Mahasiswa - <?php echo $data['nama']; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* CSS Tambahan Khusus Halaman Mahasiswa */
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; color: white; display: inline-block; }
        .bg-danger { background-color: #ef4444; }
        .bg-success { background-color: #10b981; }
        .bg-warning { background-color: #f59e0b; }
        .bg-info { background-color: #3b82f6; }
        
        .btn-upload { background: #3b82f6; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; transition: 0.2s;}
        .btn-upload:hover { background: #2563eb; }
        
        /* Efek Hover untuk Card Akses Cepat */
        .quick-access-card { transition: transform 0.2s, box-shadow 0.2s; cursor: pointer; text-decoration: none; color: inherit; }
        .quick-access-card:hover { transform: translateY(-5px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); border-color: #3b82f6; }
        
        /* Table Styling */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        td { padding: 12px; border-bottom: 1px solid #f1f5f9; color: #334155; }
        tr:last-child td { border-bottom: none; }
    </style>
</head>
<body>

<div class="dashboard">
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>SIA MAHASISWA</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="?page=dashboard" class="menu-link <?php echo $page=='dashboard'?'active':''; ?>">Dashboard</a></li>
            <li><a href="?page=krs" class="menu-link <?php echo $page=='krs'?'active':''; ?>">Isi KRS</a></li>
            <li><a href="?page=khs" class="menu-link <?php echo $page=='khs'?'active':''; ?>">Lihat Nilai</a></li>
            <li><a href="?page=absensi" class="menu-link <?php echo $page=='absensi'?'active':''; ?>">Kehadiran</a></li>
            <li><a href="?page=tugas" class="menu-link <?php echo $page=='tugas'?'active':''; ?>">Tugas Kuliah</a></li>
            <li><a href="logout.php" class="menu-link logout">Keluar</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div>
                <h3 style="margin:0;">Halo, <?php echo $data['nama']; ?></h3>
                <small style="color:#64748b;">NIM: <?php echo $nim; ?> | Prodi D3 Teknik Informatika</small>
            </div>
            <div style="background:#dbeafe; color:#1e40af; padding:5px 15px; border-radius:20px; font-weight:bold; font-size:0.9rem;">
                Mahasiswa Aktif
            </div>
        </div>

        <?php if($page=='dashboard'): ?>
            
            <div class="grid-3" style="margin-bottom: 25px;">
                <div class="card" style="border-left: 5px solid #3b82f6;">
                    <?php
                    // Hitung total SKS
                    $q_sks = mysqli_query($conn, "SELECT SUM(mk.sks) as total_sks FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id = mk.id WHERE n.mahasiswa_nim='$nim'");
                    $d_sks = mysqli_fetch_assoc($q_sks);
                    $total_sks = $d_sks['total_sks'] ? $d_sks['total_sks'] : 0;
                    ?>
                    <h4 style="margin-bottom:5px; color:#64748b; font-size:0.9rem;">Total SKS Diambil</h4>
                    <div class="value" style="font-size:2rem; font-weight:800; color:#1e293b;"><?php echo $total_sks; ?> <span style="font-size:1rem; font-weight:normal; color:#94a3b8;">SKS</span></div>
                </div>
                
                <div class="card" style="border-left: 5px solid #10b981;">
                    <h4 style="margin-bottom:5px; color:#64748b; font-size:0.9rem;">IPK Semester</h4>
                    <div class="value" style="font-size:2rem; font-weight:800; color:#10b981;">3.75</div>
                </div>
                
                <div class="card" style="border-left: 5px solid #f59e0b;">
                    <?php
                    // Hitung % Kehadiran
                    $q_total = mysqli_query($conn, "SELECT COUNT(*) as jum FROM absensi WHERE mahasiswa_nim='$nim'");
                    $d_total = mysqli_fetch_assoc($q_total); $total_absen = $d_total['jum'];
                    
                    $q_hadir = mysqli_query($conn, "SELECT COUNT(*) as jum FROM absensi WHERE mahasiswa_nim='$nim' AND status='Hadir'");
                    $d_hadir = mysqli_fetch_assoc($q_hadir); $jum_hadir = $d_hadir['jum'];
                    
                    $persen = ($total_absen > 0) ? round(($jum_hadir / $total_absen) * 100) : 0;
                    ?>
                    <h4 style="margin-bottom:5px; color:#64748b; font-size:0.9rem;">Persentase Kehadiran</h4>
                    <div class="value" style="font-size:2rem; font-weight:800; color:#f59e0b;"><?php echo $persen; ?>%</div>
                </div>
            </div>

            <?php
            // Cek tugas yang belum dikerjakan
            $q_pending = mysqli_query($conn, "SELECT * FROM tugas WHERE id NOT IN (SELECT tugas_id FROM submission_tugas WHERE mahasiswa_nim='$nim') AND deadline >= NOW()");
            $count_pending = mysqli_num_rows($q_pending);
            ?>
            <?php if($count_pending > 0): ?>
            <div class="alert" style="background:#fef2f2; border:1px solid #fecaca; padding:15px; border-radius:8px; margin-bottom:25px; display:flex; align-items:center; gap:15px;">
                <div style="font-size:2rem;">⚠️</div>
                <div>
                    <h4 style="margin:0; color:#991b1b;">Perhatian! Ada <?php echo $count_pending; ?> Tugas Belum Dikumpul</h4>
                    <p style="margin:5px 0 0 0; color:#b91c1c; font-size:0.9rem;">Segera kumpulkan sebelum deadline berakhir.</p>
                    <a href="?page=tugas" style="display:inline-block; margin-top:5px; color:#b91c1c; font-weight:bold; font-size:0.85rem;">Lihat Detail Tugas &rarr;</a>
                </div>
            </div>
            <?php endif; ?>

            <div style="margin-bottom: 30px;">
                <h4 style="color:#64748b; margin-bottom:15px; font-size:1rem; border-bottom:1px solid #e2e8f0; padding-bottom:5px;">Akses Cepat</h4>
                <div class="grid-3">
                    <a href="?page=krs" class="card quick-access-card" style="text-align:center; border:1px solid #e2e8f0;">
                        <div style="font-size:2.5rem; margin-bottom:10px;">📝</div>
                        <h4 style="color:#1e293b; margin:0;">Isi KRS</h4>
                        <span style="font-size:0.8rem; color:#64748b;">Kontrak Kuliah</span>
                    </a>
                    <a href="?page=khs" class="card quick-access-card" style="text-align:center; border:1px solid #e2e8f0;">
                        <div style="font-size:2.5rem; margin-bottom:10px;">📊</div>
                        <h4 style="color:#1e293b; margin:0;">Lihat Nilai</h4>
                        <span style="font-size:0.8rem; color:#64748b;">Transkrip & KHS</span>
                    </a>
                    <a href="?page=tugas" class="card quick-access-card" style="text-align:center; border:1px solid #e2e8f0;">
                        <div style="font-size:2.5rem; margin-bottom:10px;">📂</div>
                        <h4 style="color:#1e293b; margin:0;">Tugas Kuliah</h4>
                        <span style="font-size:0.8rem; color:#64748b;">Upload & Cek Status</span>
                    </a>
                </div>
            </div>

            <div class="card" style="margin-bottom:25px;">
                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #f1f5f9; padding-bottom:15px; margin-bottom:10px;">
                    <h4 style="margin:0; color:#334155;">📅 Jadwal Kuliah Semester Ini</h4>
                    <span class="badge bg-info">Semester Ganjil 2025</span>
                </div>
                <div class="table-responsive" style="box-shadow:none; padding:0;">
                    <table>
                        <thead>
                            <tr>
                                <th width="15%">Kode MK</th>
                                <th>Mata Kuliah</th>
                                <th width="10%">SKS</th>
                                <th>Dosen Pengampu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Query jadwal dari tabel nilai dan MK
                            $q_jadwal = mysqli_query($conn, "SELECT mk.kode_mk, mk.nama_mk, mk.sks, d.nama as nama_dosen 
                                                            FROM nilai n 
                                                            JOIN mata_kuliah mk ON n.mata_kuliah_id = mk.id 
                                                            LEFT JOIN dosen d ON mk.dosen_pengampu_nidn = d.nidn
                                                            WHERE n.mahasiswa_nim='$nim'");
                            
                            if(mysqli_num_rows($q_jadwal) > 0):
                                while($j = mysqli_fetch_assoc($q_jadwal)): ?>
                                <tr>
                                    <td><span style="background:#f1f5f9; color:#475569; padding:4px 8px; border-radius:4px; font-weight:bold; font-size:0.85rem;"><?php echo $j['kode_mk']; ?></span></td>
                                    <td style="font-weight:600; color:#1e293b;"><?php echo $j['nama_mk']; ?></td>
                                    <td style="font-weight:bold;"><?php echo $j['sks']; ?></td>
                                    <td style="color:#64748b;"><?php echo $j['nama_dosen']; ?></td>
                                </tr>
                                <?php endwhile; 
                            else: ?>
                                <tr><td colspan="4" style="text-align:center; padding:30px; color:#94a3b8;">Belum ada mata kuliah yang diambil. Silakan isi KRS terlebih dahulu.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h4 style="margin:0 0 20px 0; color:#334155; border-bottom:1px solid #f1f5f9; padding-bottom:15px;">📢 Info & Pengumuman Kampus</h4>
                
                <?php $q_info=mysqli_query($conn,"SELECT * FROM pengumuman WHERE target_role IN ('semua','mahasiswa') ORDER BY tanggal DESC LIMIT 5"); 
                if(mysqli_num_rows($q_info) > 0):
                    while($n=mysqli_fetch_assoc($q_info)): ?>
                    
                    <div style="display:flex; gap:15px; margin-bottom:20px; border-bottom:1px dashed #e2e8f0; padding-bottom:15px;">
                        <div style="background:#f0fdf4; color:#166534; padding:10px; border-radius:8px; text-align:center; min-width:60px; height:fit-content; border:1px solid #bbf7d0;">
                            <div style="font-size:1.4rem; font-weight:bold; line-height:1;"><?php echo date('d', strtotime($n['tanggal'])); ?></div>
                            <div style="font-size:0.7rem; text-transform:uppercase; font-weight:600;"><?php echo date('M', strtotime($n['tanggal'])); ?></div>
                        </div>
                        <div>
                            <h4 style="margin:0 0 5px 0; color:#1e293b; font-size:1rem;"><?php echo $n['judul']; ?></h4>
                            <p style="margin:0; color:#475569; font-size:0.95rem; line-height:1.5;"><?php echo $n['isi']; ?></p>
                        </div>
                    </div>

                    <?php endwhile; 
                else: ?>
                    <p style="color:#94a3b8; font-style:italic; text-align:center;">Tidak ada pengumuman terbaru saat ini.</p>
                <?php endif; ?>
            </div>

        <?php elseif($page=='krs'): ?>
            <div class="grid-3">
                <div class="form-box" style="grid-column: span 3;">
                    <h4 style="border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:15px;">Mata Kuliah Yang Diambil</h4>
                    <table style="margin-bottom:30px;">
                        <thead><tr><th>Kode</th><th>Nama Mata Kuliah</th><th>SKS</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php $q=mysqli_query($conn,"SELECT n.mata_kuliah_id, mk.kode_mk, mk.nama_mk, mk.sks FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id=mk.id WHERE n.mahasiswa_nim='$nim'");
                            while($r=mysqli_fetch_assoc($q)): ?>
                            <tr>
                                <td><?php echo $r['kode_mk']; ?></td>
                                <td style="font-weight:bold;"><?php echo $r['nama_mk']; ?></td>
                                <td><?php echo $r['sks']; ?></td>
                                <td><a href="?batalkan_mk=<?php echo $r['mata_kuliah_id']; ?>" class="badge bg-danger" style="text-decoration:none;" onclick="return confirm('Yakin ingin membatalkan MK ini?')">Batalkan</a></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>

                    <h4 style="border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:15px; margin-top:30px;">Katalog Mata Kuliah Tersedia</h4>
                    <table>
                        <thead><tr><th>Kode</th><th>Nama MK</th><th>SKS</th><th>Semester</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php $q=mysqli_query($conn,"SELECT * FROM mata_kuliah ORDER BY semester ASC"); while($r=mysqli_fetch_assoc($q)): ?>
                            <tr>
                                <td><?php echo $r['kode_mk']; ?></td>
                                <td><?php echo $r['nama_mk']; ?></td>
                                <td><?php echo $r['sks']; ?></td>
                                <td>Semester <?php echo $r['semester']; ?></td>
                                <td>
                                    <form method="POST">
                                        <input type="hidden" name="mk_id" value="<?php echo $r['id']; ?>">
                                        <button type="submit" name="ambil_krs" class="badge bg-info" style="border:none; cursor:pointer;">Ambil +</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif($page=='khs'): ?>
            <div class="table-responsive">
                <h4 style="margin-bottom:20px;">Kartu Hasil Studi (KHS)</h4>
                <table>
                    <thead>
                        <tr>
                            <th>Mata Kuliah</th>
                            <th style="text-align:center">Tugas</th>
                            <th style="text-align:center">UTS</th>
                            <th style="text-align:center">UAS</th>
                            <th style="text-align:center">Nilai Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $q=mysqli_query($conn,"SELECT n.*, mk.nama_mk FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id=mk.id WHERE n.mahasiswa_nim='$nim'");
                        while($r=mysqli_fetch_assoc($q)): ?>
                        <tr>
                            <td style="font-weight:600;"><?php echo $r['nama_mk']; ?></td>
                            <td style="text-align:center"><?php echo $r['tugas']; ?></td>
                            <td style="text-align:center"><?php echo $r['uts']; ?></td>
                            <td style="text-align:center"><?php echo $r['uas']; ?></td>
                            <td style="text-align:center">
                                <span style="font-weight:bold; font-size:1.1rem; color:<?php echo ($r['nilai_akhir']=='A' || $r['nilai_akhir']=='B') ? '#166534' : '#b91c1c'; ?>">
                                    <?php echo $r['nilai_akhir']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif($page=='absensi'): ?>
            <div class="table-responsive">
                <h4 style="margin-bottom:20px;">Riwayat Kehadiran</h4>
                <table>
                    <thead><tr><th>Tanggal</th><th>Mata Kuliah</th><th>Pertemuan Ke</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php $q=mysqli_query($conn,"SELECT a.*, mk.nama_mk FROM absensi a JOIN mata_kuliah mk ON a.mata_kuliah_id=mk.id WHERE a.mahasiswa_nim='$nim' ORDER BY a.tanggal DESC");
                        while($r=mysqli_fetch_assoc($q)): ?>
                        <tr>
                            <td><?php echo date('d F Y', strtotime($r['tanggal'])); ?></td>
                            <td><?php echo $r['nama_mk']; ?></td>
                            <td><?php echo $r['pertemuan_ke']; ?></td>
                            <td>
                                <?php if($r['status']=='Hadir'): ?> <span class="badge bg-success">Hadir</span>
                                <?php elseif($r['status']=='Sakit'): ?> <span class="badge bg-warning">Sakit</span>
                                <?php elseif($r['status']=='Izin'): ?> <span class="badge bg-info">Izin</span>
                                <?php else: ?> <span class="badge bg-danger">Alpha</span> <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif($page=='tugas'): ?>
            <div class="table-responsive">
                <h4 style="margin-bottom:20px;">Daftar Tugas Kuliah</h4>
                <table>
                    <thead>
                        <tr>
                            <th width="20%">Mata Kuliah</th>
                            <th width="30%">Detail Tugas</th>
                            <th width="15%">Deadline</th>
                            <th width="15%">Status</th>
                            <th width="20%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $q = mysqli_query($conn, "SELECT t.*, mk.nama_mk FROM tugas t JOIN mata_kuliah mk ON t.mata_kuliah_id = mk.id ORDER BY t.deadline ASC");
                        
                        if(mysqli_num_rows($q) > 0):
                            while($r = mysqli_fetch_assoc($q)): 
                                // Cek status submit
                                $cek = mysqli_query($conn, "SELECT * FROM submission_tugas WHERE tugas_id='".$r['id']."' AND mahasiswa_nim='$nim'");
                                $sub = mysqli_fetch_assoc($cek); 
                                $is_sub = ($sub != null);
                        ?>
                        <tr>
                            <td style="font-weight:600;"><?php echo $r['nama_mk']; ?></td>
                            <td>
                                <strong style="display:block; margin-bottom:5px;"><?php echo $r['judul']; ?></strong>
                                <span style="font-size:0.85rem; color:#64748b;"><?php echo $r['deskripsi']; ?></span>
                            </td>
                            <td>
                                <span style="color:#b91c1c; font-weight:bold; font-size:0.9rem;">
                                    <?php echo date('d M Y', strtotime($r['deadline'])); ?>
                                </span>
                                <br><small><?php echo date('H:i', strtotime($r['deadline'])); ?> WIB</small>
                            </td>
                            <td>
                                <?php if($is_sub): ?>
                                    <span class="badge bg-success">Sudah Dikumpul</span>
                                    <div style="font-size:0.75rem; color:#166534; margin-top:5px;">
                                        <?php echo date('d/m H:i', strtotime($sub['submitted_at'])); ?>
                                    </div>
                                <?php else: ?>
                                    <span class="badge bg-danger">Belum Dikumpul</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:5px;">
                                    <input type="hidden" name="tugas_id" value="<?php echo $r['id']; ?>">
                                    
                                    <input type="file" name="file_tugas" required style="font-size:0.75rem; width:100%;">
                                    
                                    <?php if(!$is_sub): ?>
                                        <button type="submit" name="upload_tugas" class="btn-upload">🚀 Upload Tugas</button>
                                    <?php else: ?>
                                        <button type="submit" name="upload_tugas" class="btn-upload" style="background:#f59e0b;">📝 Revisi File</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; 
                        else: ?>
                            <tr><td colspan="5" style="text-align:center; padding:30px;">Tidak ada tugas aktif saat ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>