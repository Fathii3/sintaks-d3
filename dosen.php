<?php
session_start();
include 'koneksi.php';

// Cek Keamanan
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'dosen') { 
    header("Location: index.php"); 
    exit; 
}

// Ambil data dosen
$data = get_user_data($conn, $_SESSION['user_id'], 'dosen');
$nidn = $data['nidn']; 

// --- FUNGSI BANTUAN: Translate Hari ---
function getHariIndo($dayInggris) {
    $arrHari = array(
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
    );
    return $arrHari[$dayInggris];
}
$hari_ini = getHariIndo(date('l'));

// ==========================================
// BAGIAN 1: LOGIKA BACKEND (PHP)
// ==========================================

// 1. TAMBAH MATERI
if (isset($_POST['add_materi'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']); 
    $desc = mysqli_real_escape_string($conn, $_POST['desc']); 
    $mk = $_POST['mk_id']; 
    mysqli_query($conn, "INSERT INTO materi (judul, deskripsi, mata_kuliah_id, dosen_nidn) VALUES ('$judul','$desc','$mk','$nidn')");
    header("Location: ?page=materi");
}
if (isset($_GET['del_materi'])) {
    $id = $_GET['del_materi'];
    mysqli_query($conn, "DELETE FROM materi WHERE id='$id'");
    header("Location: ?page=materi");
}

// 2. KELOLA TUGAS
if (isset($_POST['add_tugas'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $desc  = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $deadline = $_POST['deadline']; 
    $mk_id = $_POST['mk_id'];
    $q = "INSERT INTO tugas (judul, deskripsi, deadline, mata_kuliah_id, dosen_nidn) VALUES ('$judul', '$desc', '$deadline', '$mk_id', '$nidn')";
    if(mysqli_query($conn, $q)){
        echo "<script>alert('Tugas berhasil dibuat!'); window.location='?page=tugas';</script>";
    }
}
if (isset($_GET['del_tugas'])) {
    $id = $_GET['del_tugas'];
    mysqli_query($conn, "DELETE FROM tugas WHERE id='$id'");
    header("Location: ?page=tugas");
}

// 3. UPDATE NILAI
if (isset($_POST['bulk_update_nilai'])) {
    $mk_id = $_POST['mk_id'];
    $data_tugas = $_POST['tugas']; 
    $data_uts   = $_POST['uts'];
    $data_uas   = $_POST['uas'];
    foreach ($data_tugas as $id_nilai => $val_tugas) {
        $tugas = floatval($val_tugas);
        $uts   = floatval($data_uts[$id_nilai]);
        $uas   = floatval($data_uas[$id_nilai]);
        $akhir_num = ($tugas * 0.3) + ($uts * 0.3) + ($uas * 0.4);
        
        if ($akhir_num >= 85) $akhir_char = 'A';
        elseif ($akhir_num >= 70) $akhir_char = 'B';
        elseif ($akhir_num >= 60) $akhir_char = 'C';
        elseif ($akhir_num >= 50) $akhir_char = 'D';
        else $akhir_char = 'E';

        mysqli_query($conn, "UPDATE nilai SET tugas='$tugas', uts='$uts', uas='$uas', nilai_akhir='$akhir_char' WHERE id='$id_nilai'");
    }
    echo "<script>alert('Semua nilai berhasil disimpan!'); window.location='?page=nilai&action=detail&mk_id=$mk_id';</script>";
}

// 4. ABSENSI (SESI BARU & UPDATE)
if (isset($_POST['add_session'])) {
    $mk_id = $_POST['mk_id']; $pert = $_POST['pertemuan']; $tgl = $_POST['tgl'];
    $cek = mysqli_query($conn, "SELECT * FROM absensi WHERE mata_kuliah_id='$mk_id' AND pertemuan_ke='$pert'");
    if(mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Sesi pertemuan ini sudah ada!'); window.location='?page=absensi';</script>";
    } else {
        header("Location: ?page=absensi&action=detail&mk_id=$mk_id&pert=$pert&tgl=$tgl");
    }
}
if (isset($_POST['bulk_update_absensi'])) {
    $mk_id = $_POST['mk_id']; $pert = $_POST['pertemuan']; $tgl  = $_POST['tanggal'];
    $data_absensi = $_POST['status']; 
    foreach ($data_absensi as $nim => $status) {
        $cek = mysqli_query($conn, "SELECT id FROM absensi WHERE mahasiswa_nim='$nim' AND mata_kuliah_id='$mk_id' AND pertemuan_ke='$pert'");
        if (mysqli_num_rows($cek) > 0) {
            mysqli_query($conn, "UPDATE absensi SET status='$status', tanggal='$tgl' WHERE mahasiswa_nim='$nim' AND mata_kuliah_id='$mk_id' AND pertemuan_ke='$pert'");
        } else {
            mysqli_query($conn, "INSERT INTO absensi (pertemuan_ke, tanggal, mahasiswa_nim, mata_kuliah_id, status) VALUES ('$pert', '$tgl', '$nim', '$mk_id', '$status')");
        }
    }
    echo "<script>alert('Data kehadiran berhasil disimpan!'); window.location='?page=absensi';</script>";
}

// 5. UPDATE PROFIL
if (isset($_POST['update_profile'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']); 
    $hp = mysqli_real_escape_string($conn, $_POST['no_hp']); 
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $pass_baru = $_POST['password_baru'];
    
    $pesan_notifikasi = "Data profil berhasil diperbarui!";
    
    // Update Data Dosen
    $q_update = "UPDATE dosen SET email='$email', no_hp='$hp', alamat='$alamat' WHERE nidn='$nidn'";
    mysqli_query($conn, $q_update);
    
    // Update Password
    if(!empty($pass_baru)){
        $pass_md5 = md5($pass_baru);
        mysqli_query($conn, "UPDATE users SET password='$pass_md5' WHERE id='{$_SESSION['user_id']}'");
        $pesan_notifikasi = "Password dan profil berhasil diperbarui!";
    }

    // Upload Foto
    if(!empty($_FILES['foto']['name'])){
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $nama_file = "dosen_" . $nidn . "." . $ext;
        $target = "uploads/profil/" . $nama_file;
        if (!is_dir("uploads/profil")) mkdir("uploads/profil", 0777, true);
        if(move_uploaded_file($_FILES['foto']['tmp_name'], $target)){
            mysqli_query($conn, "UPDATE dosen SET foto_profil='$target' WHERE nidn='$nidn'");
            $pesan_notifikasi = "Gambarmu berhasil diupload!";
        }
    }
    echo "<script>alert('$pesan_notifikasi'); window.location='?page=profile';</script>";
}

// 6. KIRIM BANTUAN (FITUR BARU)
if (isset($_POST['kirim_bantuan'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $desc = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    mysqli_query($conn, "INSERT INTO bantuan (user_id, role, judul, deskripsi) VALUES ('{$_SESSION['user_id']}', 'dosen', '$judul', '$desc')");
    echo "<script>alert('Laporan berhasil dikirim ke Prodi!'); window.location='?page=bantuan';</script>";
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Portal Dosen - <?php echo $data['nama']; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .header-actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #e2e8f0; }
        .radio-group { display: flex; gap: 10px; }
        .radio-label { cursor: pointer; padding: 5px 10px; border-radius: 4px; border: 1px solid #e2e8f0; font-size: 0.85rem; display: flex; align-items: center; gap: 5px; }
        .radio-label:hover { background: #f8fafc; }
        .radio-label:has(input[value="Hadir"]:checked) { background: #dcfce7; border-color: #86efac; color: #166534; }
        .radio-label:has(input[value="Sakit"]:checked) { background: #fef9c3; border-color: #fde047; color: #854d0e; }
        .radio-label:has(input[value="Izin"]:checked) { background: #dbeafe; border-color: #93c5fd; color: #1e40af; }
        .radio-label:has(input[value="Alpha"]:checked) { background: #fee2e2; border-color: #fca5a5; color: #991b1b; }
        .input-nilai { width: 60px; padding: 5px; border: 1px solid #cbd5e1; border-radius: 4px; text-align: center; }
        
        .jadwal-badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; }
        .bg-lantai { background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; }
        .bg-ruang { background: #f3e8ff; color: #9333ea; border: 1px solid #e9d5ff; }
    </style>
</head>
<body>

<div class="dashboard">
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>PORTAL DOSEN</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="?page=dashboard" class="menu-link <?php echo $page=='dashboard'?'active':''; ?>">📊 Dashboard</a></li>
            <li><a href="?page=profile" class="menu-link <?php echo $page=='profile'?'active':''; ?>">👤 Profil Saya</a></li>
            <li><a href="?page=materi" class="menu-link <?php echo $page=='materi'?'active':''; ?>">📚 Kelola Materi</a></li>
            <li><a href="?page=tugas" class="menu-link <?php echo $page=='tugas'?'active':''; ?>">📝 Kelola Tugas</a></li>
            <li><a href="?page=absensi" class="menu-link <?php echo $page=='absensi'?'active':''; ?>">📅 Absensi</a></li>
            <li><a href="?page=nilai" class="menu-link <?php echo $page=='nilai'?'active':''; ?>">🎓 Input Nilai</a></li>
            <li><a href="?page=bantuan" class="menu-link <?php echo $page=='bantuan'?'active':''; ?>">🆘 Lapor ke Prodi</a></li>
            <li><a href="logout.php" class="menu-link logout">🚪 Keluar</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div>
                <h3 style="margin:0;">Halo, <?php echo $data['nama']; ?></h3>
                <small style="color:#64748b;">NIDN: <?php echo $nidn; ?></small>
            </div>
            <span class="badge bg-info">Dosen Aktif</span>
        </div>

        <?php if($page=='dashboard'): ?>
            
            <div class="card" style="margin-bottom: 25px; border-left: 5px solid #0f766e;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                    <h4 style="margin:0; color:#0f766e;">📅 Jadwal Mengajar Hari Ini (<?php echo $hari_ini; ?>)</h4>
                    <span style="font-size:0.9rem; color:#64748b;"><?php echo date('d F Y'); ?></span>
                </div>
                
                <div class="table-responsive" style="box-shadow:none; padding:0; border:none;">
                    <table>
                        <thead>
                            <tr>
                                <th>Jam</th>
                                <th>Mata Kuliah</th>
                                <th>Kelas</th>
                                <th>Ruangan / Lokasi</th>
                                <th>Lantai</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q_jadwal = mysqli_query($conn, "SELECT * FROM mata_kuliah WHERE dosen_pengampu_nidn='$nidn' AND hari='$hari_ini' ORDER BY jam_kuliah ASC");
                            
                            if(mysqli_num_rows($q_jadwal) > 0):
                                while($j = mysqli_fetch_assoc($q_jadwal)): 
                            ?>
                            <tr>
                                <td style="font-weight:bold; color:#1e293b;"><?php echo $j['jam_kuliah']; ?></td>
                                <td>
                                    <strong style="display:block;"><?php echo $j['nama_mk']; ?></strong>
                                    <small style="color:#64748b;"><?php echo $j['kode_mk']; ?> - <?php echo $j['sks']; ?> SKS</small>
                                </td>
                                <td><span class="badge bg-info"><?php echo $j['nama_kelas']; ?></span></td>
                                <td><span class="jadwal-badge bg-ruang">📍 <?php echo $j['ruangan']; ?></span></td>
                                <td><span class="jadwal-badge bg-lantai">Lt. <?php echo $j['lantai']; ?></span></td>
                                <td><a href="?page=absensi&action=create" class="btn btn-primary btn-sm">Buka Absen</a></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding:30px; color:#94a3b8;">
                                    <i>Tidak ada jadwal mengajar pada hari <?php echo $hari_ini; ?>.</i>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h4>📌 Papan Pengumuman</h4>
                <?php $q = mysqli_query($conn,"SELECT * FROM pengumuman WHERE target_role IN ('semua','dosen') ORDER BY tanggal DESC"); 
                while($n = mysqli_fetch_assoc($q)): ?>
                <div class="alert" style="background:#f0f9ff; border:1px solid #bae6fd; color:#0369a1; margin-bottom:10px;">
                    <div style="font-weight:bold; display:flex; justify-content:space-between;">
                        <?php echo $n['judul']; ?> 
                        <span style="font-size:0.8rem; opacity:0.8;"><?php echo date('d M Y', strtotime($n['tanggal'])); ?></span>
                    </div>
                    <p style="margin-top:5px;"><?php echo $n['isi']; ?></p>
                </div>
                <?php endwhile; ?>
            </div>

        <?php elseif($page=='profile'): ?>
            <div class="profile-container">
                <div class="profile-card">
                    <div class="profile-bg-decor"></div>
                    <div class="profile-avatar-wrapper">
                        <?php $foto = !empty($data['foto_profil']) ? $data['foto_profil'] : 'https://ui-avatars.com/api/?name='.urlencode($data['nama']).'&background=0f766e&color=fff&size=200'; ?>
                        <img src="<?php echo $foto; ?>" alt="Foto Profil" class="profile-avatar">
                    </div>
                    <h3 class="profile-name"><?php echo $data['nama']; ?></h3>
                    <span class="profile-role">Dosen Pengajar</span>
                    <div class="profile-stats">
                        <div class="stat-box">
                            <h3><?php echo mysqli_num_rows(mysqli_query($conn, "SELECT id FROM materi WHERE dosen_nidn='$nidn'")); ?></h3>
                            <span>Materi Upload</span>
                        </div>
                        <div class="stat-box">
                            <h3><?php echo mysqli_num_rows(mysqli_query($conn, "SELECT id FROM tugas WHERE dosen_nidn='$nidn'")); ?></h3>
                            <span>Tugas Aktif</span>
                        </div>
                    </div>
                </div>

                <div class="profile-edit-card">
                    <h4 class="section-title">⚙️ Edit Informasi Pribadi</h4>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-grid">
                            <div class="form-group"><label>NIDN (Tidak dapat diubah)</label><input type="text" class="input-field" value="<?php echo $data['nidn']; ?>" disabled style="background:#f8fafc;"></div>
                            <div class="form-group"><label>Nama Lengkap</label><input type="text" class="input-field" value="<?php echo $data['nama']; ?>" disabled style="background:#f8fafc;"></div>
                            <div class="form-group"><label>Email</label><input type="email" name="email" class="input-field" value="<?php echo isset($data['email'])?$data['email']:''; ?>" placeholder="email@kampus.ac.id"></div>
                            <div class="form-group"><label>No. WhatsApp</label><input type="text" name="no_hp" class="input-field" value="<?php echo isset($data['no_hp'])?$data['no_hp']:''; ?>" placeholder="0812..."></div>
                            <div class="form-group full-width"><label>Alamat Lengkap</label><textarea name="alamat" class="input-field" rows="2"><?php echo isset($data['alamat'])?$data['alamat']:''; ?></textarea></div>
                            <div class="full-width"><h4 class="section-title" style="margin-top:20px;">🔒 Keamanan & Foto</h4></div>
                            <div class="form-group"><label>Password Baru (Opsional)</label><input type="password" name="password_baru" class="input-field" placeholder="Isi hanya jika ingin mengganti password"></div>
                            <div class="form-group"><label>Foto Profil Baru</label><div class="file-upload-wrapper" onclick="document.getElementById('foto_upload').click()"><span style="font-size:2rem;">📷</span><br><span style="font-size:0.9rem; color:#64748b;">Klik untuk upload foto baru</span><input type="file" name="foto" id="foto_upload" style="display:none;" onchange="alert('Foto terpilih: ' + this.files[0].name)"></div></div>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary" style="margin-top:25px; width:100%;">💾 Simpan Perubahan Profil</button>
                    </form>
                </div>
            </div>

        <?php elseif($page=='materi'): ?>
            <div class="form-box">
                <h4 class="section-title">Upload Materi Baru</h4>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group"><label>Mata Kuliah</label><select name="mk_id" class="input-field" required><?php $m = mysqli_query($conn,"SELECT * FROM mata_kuliah WHERE dosen_pengampu_nidn='$nidn'"); while($r = mysqli_fetch_assoc($m)){echo "<option value='{$r['id']}'>{$r['nama_mk']}</option>";} ?></select></div>
                        <div class="form-group"><label>Judul Materi</label><input type="text" name="judul" class="input-field" placeholder="Judul Materi" required></div>
                        <div class="form-group full-width"><label>Deskripsi / Link</label><textarea name="desc" class="input-field" placeholder="Deskripsi materi atau link download"></textarea></div>
                    </div>
                    <button type="submit" name="add_materi" class="btn btn-primary">🚀 Upload Materi</button>
                </form>
            </div>
            <div class="table-responsive">
                <table>
                    <thead><tr><th>MK</th><th>Judul</th><th>Deskripsi</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php $q = mysqli_query($conn,"SELECT m.*, mk.nama_mk FROM materi m JOIN mata_kuliah mk ON m.mata_kuliah_id=mk.id WHERE m.dosen_nidn='$nidn'");
                        while($r = mysqli_fetch_assoc($q)): ?>
                        <tr><td><?php echo $r['nama_mk']; ?></td><td><?php echo $r['judul']; ?></td><td><?php echo $r['deskripsi']; ?></td><td><a href="?del_materi=<?php echo $r['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a></td></tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif($page=='tugas'): ?>
             <?php if($action == 'list'): ?>
                <div class="card">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                        <h4 style="margin:0;">📂 Daftar Tugas Kuliah</h4>
                        <a href="?page=tugas&action=create" class="btn btn-primary btn-sm">+ Buat Tugas Baru</a>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>Mata Kuliah</th><th>Judul Tugas</th><th>Deadline</th><th>Terkumpul</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php 
                                $q = mysqli_query($conn, "SELECT t.*, mk.nama_mk FROM tugas t JOIN mata_kuliah mk ON t.mata_kuliah_id=mk.id WHERE t.dosen_nidn='$nidn' ORDER BY t.deadline DESC");
                                if(mysqli_num_rows($q) > 0): while($r = mysqli_fetch_assoc($q)): $count = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM submission_tugas WHERE tugas_id='".$r['id']."'")); ?>
                                <tr>
                                    <td style="font-weight:600;"><?php echo $r['nama_mk']; ?></td>
                                    <td><strong><?php echo $r['judul']; ?></strong><br><small><?php echo substr($r['deskripsi'], 0, 40); ?>...</small></td>
                                    <td><span style="color:#b91c1c; font-weight:bold;"><?php echo date('d M Y H:i', strtotime($r['deadline'])); ?></span></td>
                                    <td><span class="badge bg-info"><?php echo $count; ?> Mhs</span></td>
                                    <td><a href="?page=tugas&action=detail&id=<?php echo $r['id']; ?>" class="btn btn-primary btn-sm">Periksa</a> <a href="?del_tugas=<?php echo $r['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a></td>
                                </tr>
                                <?php endwhile; else: ?><tr><td colspan="5" style="text-align:center;">Belum ada tugas.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php elseif($action == 'create'): ?>
                <div class="form-box">
                    <h4 class="section-title">➕ Buat Tugas Baru</h4>
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group"><label>Mata Kuliah</label><select name="mk_id" class="input-field" required><?php $m = mysqli_query($conn,"SELECT * FROM mata_kuliah WHERE dosen_pengampu_nidn='$nidn'"); while($r = mysqli_fetch_assoc($m)){echo "<option value='{$r['id']}'>{$r['nama_mk']}</option>";} ?></select></div>
                            <div class="form-group"><label>Judul Tugas</label><input type="text" name="judul" class="input-field" required></div>
                            <div class="form-group full-width"><label>Deskripsi</label><textarea name="deskripsi" class="input-field" required></textarea></div>
                            <div class="form-group"><label>Deadline</label><input type="datetime-local" name="deadline" class="input-field" required></div>
                        </div>
                        <button type="submit" name="add_tugas" class="btn btn-primary" style="margin-top:20px;">Terbitkan Tugas</button>
                        <a href="?page=tugas" class="btn btn-warning" style="margin-top:20px;">Batal</a>
                    </form>
                </div>
            <?php elseif($action == 'detail'): ?>
                 <?php $tugas_id = $_GET['id']; $info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT t.*, mk.nama_mk FROM tugas t JOIN mata_kuliah mk ON t.mata_kuliah_id=mk.id WHERE t.id='$tugas_id'")); ?>
                 <div class="card">
                    <div style="display:flex; justify-content:space-between; margin-bottom:20px;">
                        <div><h3 style="margin:0;"><?php echo $info['judul']; ?></h3><p style="color:#64748b;"><?php echo $info['nama_mk']; ?></p></div>
                        <a href="?page=tugas" class="btn btn-danger btn-sm">Kembali</a>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>NIM</th><th>Nama</th><th>Waktu Submit</th><th>File</th></tr></thead>
                            <tbody>
                                <?php $q_sub = mysqli_query($conn, "SELECT s.*, m.nama, m.nim FROM submission_tugas s JOIN mahasiswa m ON s.mahasiswa_nim=m.nim WHERE s.tugas_id='$tugas_id' ORDER BY s.submitted_at DESC");
                                if(mysqli_num_rows($q_sub) > 0): while($s = mysqli_fetch_assoc($q_sub)): $is_late = (strtotime($s['submitted_at']) > strtotime($info['deadline'])); ?>
                                <tr>
                                    <td><?php echo $s['nim']; ?></td><td><?php echo $s['nama']; ?></td>
                                    <td><?php echo date('d M H:i', strtotime($s['submitted_at'])); ?> <?php if($is_late): ?><span class="badge bg-danger">Telat</span><?php endif; ?></td>
                                    <td><a href="<?php echo $s['file_path']; ?>" target="_blank" class="btn btn-primary btn-sm">📥 Download</a></td>
                                </tr>
                                <?php endwhile; else: ?><tr><td colspan="4" style="text-align:center;">Belum ada yang mengumpulkan.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                 </div>
            <?php endif; ?>

        <?php elseif($page=='absensi'): ?>
            <?php if($action == 'list'): ?>
                <div class="card">
                     <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                        <h4 style="margin:0;">📅 Riwayat Pertemuan</h4>
                        <a href="?page=absensi&action=create" class="btn btn-primary btn-sm">+ Tambah Sesi</a>
                    </div>
                     <div class="table-responsive">
                        <table>
                            <thead><tr><th>Mata Kuliah</th><th>Pertemuan</th><th>Tanggal</th><th>Jml Mhs</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php $q_sesi = mysqli_query($conn, "SELECT a.mata_kuliah_id, mk.nama_mk, a.pertemuan_ke, MAX(a.tanggal) as tgl, COUNT(DISTINCT a.mahasiswa_nim) as jum_mhs FROM absensi a JOIN mata_kuliah mk ON a.mata_kuliah_id=mk.id WHERE mk.dosen_pengampu_nidn='$nidn' GROUP BY a.mata_kuliah_id, a.pertemuan_ke ORDER BY a.pertemuan_ke DESC");
                                while($s = mysqli_fetch_assoc($q_sesi)): ?>
                                    <tr><td><?php echo $s['nama_mk']; ?></td><td style="text-align:center;"><?php echo $s['pertemuan_ke']; ?></td><td><?php echo date('d M Y', strtotime($s['tgl'])); ?></td><td><?php echo $s['jum_mhs']; ?></td>
                                    <td><a href="?page=absensi&action=detail&mk_id=<?php echo $s['mata_kuliah_id']; ?>&pert=<?php echo $s['pertemuan_ke']; ?>&tgl=<?php echo $s['tgl']; ?>" class="btn btn-primary btn-sm">Edit</a></td></tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php elseif($action == 'create'): ?>
                <div class="form-box" style="max-width:500px; margin:0 auto;">
                    <h4 class="section-title">Buat Sesi Absensi</h4>
                    <form method="POST">
                        <div class="form-group"><label>Mata Kuliah</label><select name="mk_id" class="input-field" required><?php $m = mysqli_query($conn,"SELECT * FROM mata_kuliah WHERE dosen_pengampu_nidn='$nidn'"); while($r = mysqli_fetch_assoc($m)){echo "<option value='{$r['id']}'>{$r['nama_mk']}</option>";} ?></select></div>
                        <div class="form-group"><label>Pertemuan Ke-</label><input type="number" name="pertemuan" class="input-field" required></div>
                        <div class="form-group"><label>Tanggal</label><input type="date" name="tgl" class="input-field" value="<?php echo date('Y-m-d'); ?>" required></div>
                        <button type="submit" name="add_session" class="btn btn-primary" style="width:100%;">Lanjut</button>
                    </form>
                </div>
            <?php elseif($action == 'detail'): ?>
                <?php $mk_id = $_GET['mk_id']; $pert = $_GET['pert']; $tgl = isset($_GET['tgl']) ? $_GET['tgl'] : date('Y-m-d'); $info_mk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mata_kuliah WHERE id='$mk_id'")); ?>
                <form method="POST">
                    <input type="hidden" name="mk_id" value="<?php echo $mk_id; ?>"><input type="hidden" name="pertemuan" value="<?php echo $pert; ?>">
                    <div class="card">
                        <div class="header-actions">
                            <div><h3 style="margin:0;"><?php echo $info_mk['nama_mk']; ?></h3><p>Pertemuan Ke-<?php echo $pert; ?> | Tgl: <input type="date" name="tanggal" value="<?php echo $tgl; ?>" style="border:1px solid #cbd5e1; border-radius:4px;"></p></div>
                            <button type="submit" name="bulk_update_absensi" class="btn btn-primary">💾 Simpan Absensi</button>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead><tr><th>NIM</th><th>Nama</th><th>Status Kehadiran</th></tr></thead>
                                <tbody>
                                    <?php $q_mhs = mysqli_query($conn, "SELECT * FROM mahasiswa ORDER BY nim ASC");
                                    while($mhs = mysqli_fetch_assoc($q_mhs)):
                                        $cek = mysqli_query($conn, "SELECT status FROM absensi WHERE mahasiswa_nim='{$mhs['nim']}' AND mata_kuliah_id='$mk_id' AND pertemuan_ke='$pert'");
                                        $data_absen = mysqli_fetch_assoc($cek); $status = isset($data_absen['status']) ? $data_absen['status'] : 'Alpha'; ?>
                                    <tr>
                                        <td><?php echo $mhs['nim']; ?></td><td><?php echo $mhs['nama']; ?></td>
                                        <td>
                                            <div class="radio-group">
                                                <label class="radio-label"><input type="radio" name="status[<?php echo $mhs['nim']; ?>]" value="Hadir" <?php echo ($status=='Hadir')?'checked':''; ?>> Hadir</label>
                                                <label class="radio-label"><input type="radio" name="status[<?php echo $mhs['nim']; ?>]" value="Sakit" <?php echo ($status=='Sakit')?'checked':''; ?>> Sakit</label>
                                                <label class="radio-label"><input type="radio" name="status[<?php echo $mhs['nim']; ?>]" value="Izin" <?php echo ($status=='Izin')?'checked':''; ?>> Izin</label>
                                                <label class="radio-label"><input type="radio" name="status[<?php echo $mhs['nim']; ?>]" value="Alpha" <?php echo ($status=='Alpha')?'checked':''; ?>> Alpha</label>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </form>
            <?php endif; ?>

        <?php elseif($page=='nilai'): ?>
             <?php if($action == 'list'): ?>
                <div class="card">
                    <h4 style="margin-bottom:20px;">Input Nilai Mahasiswa</h4>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php $q_mk = mysqli_query($conn, "SELECT * FROM mata_kuliah WHERE dosen_pengampu_nidn='$nidn'");
                                while($r = mysqli_fetch_assoc($q_mk)): ?>
                                <tr><td><?php echo $r['kode_mk']; ?></td><td><?php echo $r['nama_mk']; ?></td><td><?php echo $r['sks']; ?></td>
                                <td><a href="?page=nilai&action=detail&mk_id=<?php echo $r['id']; ?>" class="btn btn-primary btn-sm">Input Nilai</a></td></tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
             <?php elseif($action == 'detail'): ?>
                 <?php $mk_id = $_GET['mk_id']; $info_mk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mata_kuliah WHERE id='$mk_id'")); ?>
                 <form method="POST">
                    <input type="hidden" name="mk_id" value="<?php echo $mk_id; ?>">
                    <div class="card">
                        <div class="header-actions">
                             <h3 style="margin:0;"><?php echo $info_mk['nama_mk']; ?></h3>
                             <button type="submit" name="bulk_update_nilai" class="btn btn-primary">💾 Simpan Semua Nilai</button>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead><tr><th>NIM</th><th>Nama</th><th>Tugas</th><th>UTS</th><th>UAS</th><th>Nilai Akhir</th></tr></thead>
                                <tbody>
                                    <?php $q_nilai = mysqli_query($conn, "SELECT n.*, m.nama, m.nim FROM nilai n JOIN mahasiswa m ON n.mahasiswa_nim=m.nim WHERE n.mata_kuliah_id='$mk_id' ORDER BY m.nim ASC");
                                    while($row = mysqli_fetch_assoc($q_nilai)): ?>
                                    <tr>
                                        <td><?php echo $row['nim']; ?></td><td><?php echo $row['nama']; ?></td>
                                        <td><input type="number" name="tugas[<?php echo $row['id']; ?>]" value="<?php echo $row['tugas']; ?>" class="input-nilai"></td>
                                        <td><input type="number" name="uts[<?php echo $row['id']; ?>]" value="<?php echo $row['uts']; ?>" class="input-nilai"></td>
                                        <td><input type="number" name="uas[<?php echo $row['id']; ?>]" value="<?php echo $row['uas']; ?>" class="input-nilai"></td>
                                        <td style="font-weight:bold;"><?php echo $row['nilai_akhir']; ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                 </form>
             <?php endif; ?>

        <?php elseif($page=='bantuan'): ?>
            <div class="grid-3">
                <div class="form-box" style="grid-column: span 2;">
                    <h4 class="section-title">📨 Pusat Bantuan Dosen</h4>
                    <form method="POST">
                        <div class="form-group"><label>Perihal</label><input type="text" name="judul" class="input-field" required></div>
                        <div class="form-group"><label>Isi Pesan</label><textarea name="deskripsi" class="input-field" style="height:150px;" required></textarea></div>
                        <button type="submit" name="kirim_bantuan" class="btn btn-primary">Kirim ke Admin Prodi</button>
                    </form>
                </div>
                <div class="card">
                    <h4 class="section-title">Riwayat Pesan</h4>
                    <?php $q_b=mysqli_query($conn, "SELECT * FROM bantuan WHERE user_id='{$_SESSION['user_id']}' ORDER BY tanggal DESC");
                    while($b=mysqli_fetch_assoc($q_b)): ?>
                    <div style="border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:10px;">
                        <strong><?php echo $b['judul']; ?></strong><br>
                        <small class="text-muted"><?php echo date('d/m/Y', strtotime($b['tanggal'])); ?></small><br>
                        <span class="badge <?php echo $b['status']=='Selesai'?'bg-success':'bg-warning'; ?>"><?php echo $b['status']; ?></span>
                        
                        <?php if(!empty($b['balasan'])): ?>
                            <div style="background:#f0fdfa; border-left:4px solid #0f766e; padding:10px; margin-top:10px; border-radius:4px; font-size:0.9rem;">
                                <strong style="color:#0f766e;">💬 Balasan Prodi:</strong><br>
                                <?php echo $b['balasan']; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>