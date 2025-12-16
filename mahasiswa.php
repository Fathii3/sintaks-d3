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

// A. AMBIL KRS
if (isset($_POST['ambil_krs'])) {
    $mk_id = $_POST['mk_id'];
    $cek = mysqli_query($conn, "SELECT * FROM nilai WHERE mahasiswa_nim='$nim' AND mata_kuliah_id='$mk_id'");
    if(mysqli_num_rows($cek) == 0) {
        $q_insert = "INSERT INTO nilai (mahasiswa_nim, mata_kuliah_id, tugas, uts, uas, nilai_akhir) VALUES ('$nim', '$mk_id', 0, 0, 0, '-')";
        mysqli_query($conn, $q_insert);
    }
    header("Location: ?page=krs");
}

// B. BATAL KRS
if (isset($_GET['batalkan_mk'])) {
    $mk_id = $_GET['batalkan_mk'];
    mysqli_query($conn, "DELETE FROM nilai WHERE mahasiswa_nim='$nim' AND mata_kuliah_id='$mk_id'");
    header("Location: ?page=krs");
}

// C. UPLOAD TUGAS
if (isset($_POST['upload_tugas'])) {
    $tugas_id = $_POST['tugas_id'];
    $filename   = $_FILES['file_tugas']['name'];
    $temp_file  = $_FILES['file_tugas']['tmp_name'];
    $file_ext   = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    $allowed_ext = array("pdf", "doc", "docx", "zip", "jpg", "png");
    if(in_array($file_ext, $allowed_ext)) {
        $new_filename = $nim . "_" . $tugas_id . "_" . rand(100,999) . "." . $file_ext;
        $target_dir = "uploads/"; 
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $target_path = $target_dir . $new_filename;

        if (move_uploaded_file($temp_file, $target_path)) {
            $cek_submit = mysqli_query($conn, "SELECT * FROM submission_tugas WHERE tugas_id='$tugas_id' AND mahasiswa_nim='$nim'");
            if(mysqli_num_rows($cek_submit) > 0) {
                $query = "UPDATE submission_tugas SET file_path='$target_path', submitted_at=NOW() WHERE tugas_id='$tugas_id' AND mahasiswa_nim='$nim'";
            } else {
                $query = "INSERT INTO submission_tugas (tugas_id, mahasiswa_nim, file_path) VALUES ('$tugas_id', '$nim', '$target_path')";
            }
            if(mysqli_query($conn, $query)){
                echo "<script>alert('Tugas Berhasil Dikirim!'); window.location='?page=tugas';</script>";
            }
        }
    } else {
        echo "<script>alert('Format file tidak diizinkan! Hanya PDF, DOC, ZIP, JPG, PNG.');</script>";
    }
}

// D. UPDATE PROFIL
if (isset($_POST['update_profile'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']); 
    $hp = mysqli_real_escape_string($conn, $_POST['no_hp']); 
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $pass_baru = $_POST['password_baru'];
    
    $pesan_notifikasi = "Data profil berhasil diperbarui!";
    
    $q_update = "UPDATE mahasiswa SET email='$email', no_hp='$hp', alamat='$alamat' WHERE nim='$nim'";
    mysqli_query($conn, $q_update);
    
    if(!empty($pass_baru)){
        $pass_md5 = md5($pass_baru);
        mysqli_query($conn, "UPDATE users SET password='$pass_md5' WHERE id='{$_SESSION['user_id']}'");
        $pesan_notifikasi = "Password dan profil berhasil diperbarui!";
    }

    if(!empty($_FILES['foto']['name'])){
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $nama_file = "mhs_" . $nim . "." . $ext;
        $target = "uploads/profil/" . $nama_file;
        if (!is_dir("uploads/profil")) mkdir("uploads/profil", 0777, true);
        
        if(move_uploaded_file($_FILES['foto']['tmp_name'], $target)){
            mysqli_query($conn, "UPDATE mahasiswa SET foto_profil='$target' WHERE nim='$nim'");
            $pesan_notifikasi = "Gambarmu berhasil diupload!";
        }
    }

    echo "<script>alert('$pesan_notifikasi'); window.location='?page=profile';</script>";
}

// E. KIRIM BANTUAN (FITUR PELAPORAN)
if (isset($_POST['kirim_bantuan'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $desc = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    mysqli_query($conn, "INSERT INTO bantuan (user_id, role, judul, deskripsi) VALUES ('{$_SESSION['user_id']}', 'mahasiswa', '$judul', '$desc')");
    echo "<script>alert('Laporan berhasil dikirim ke Prodi!'); window.location='?page=bantuan';</script>";
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SIA Mahasiswa - <?php echo $data['nama']; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .btn-upload { background: #3b82f6; color: white; border: none; padding: 8px 15px; border-radius: 6px; cursor: pointer; transition: 0.2s; font-size: 0.85rem;}
        .btn-upload:hover { background: #2563eb; }
        .jadwal-lokasi { font-size: 0.8rem; background: #f3e8ff; color: #9333ea; padding: 2px 8px; border-radius: 4px; display: inline-block; margin-top: 4px; border: 1px solid #e9d5ff; font-weight: 600; }
        .jadwal-waktu { font-weight: bold; color: #334155; }
    </style>
</head>
<body>

<div class="dashboard">
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>SIA MAHASISWA</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="?page=dashboard" class="menu-link <?php echo $page=='dashboard'?'active':''; ?>">📊 Dashboard</a></li>
            <li><a href="?page=profile" class="menu-link <?php echo $page=='profile'?'active':''; ?>">👤 Profil Saya</a></li>
            <li><a href="?page=krs" class="menu-link <?php echo $page=='krs'?'active':''; ?>">📝 Isi KRS</a></li>
            <li><a href="?page=khs" class="menu-link <?php echo $page=='khs'?'active':''; ?>">📜 Lihat Nilai</a></li>
            <li><a href="?page=absensi" class="menu-link <?php echo $page=='absensi'?'active':''; ?>">📅 Kehadiran</a></li>
            <li><a href="?page=tugas" class="menu-link <?php echo $page=='tugas'?'active':''; ?>">📂 Tugas Kuliah</a></li>
            <li><a href="?page=prestasi" class="menu-link <?php echo $page=='prestasi'?'active':''; ?>">🏆 Prestasi</a></li>
            <li><a href="?page=bantuan" class="menu-link <?php echo $page=='bantuan'?'active':''; ?>">🆘 Bantuan</a></li>
            <li><a href="logout.php" class="menu-link logout">🚪 Keluar</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div>
                <h3 style="margin:0;">Halo, <?php echo $data['nama']; ?></h3>
                <small style="color:#64748b;">NIM: <?php echo $nim; ?> | Prodi D3 Teknik Informatika</small>
            </div>
            <span class="badge bg-success">Mahasiswa Aktif</span>
        </div>

        <?php if($page=='dashboard'): ?>
            <div class="grid-3">
                
                <div class="card">
                    <?php
                    $q_sks = mysqli_query($conn, "SELECT SUM(mk.sks) as total_sks FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id = mk.id WHERE n.mahasiswa_nim='$nim'");
                    $d_sks = mysqli_fetch_assoc($q_sks);
                    $total_sks = $d_sks['total_sks'] ? $d_sks['total_sks'] : 0;
                    ?>
                    <h4>Total SKS</h4>
                    <div class="value"><?php echo $total_sks; ?></div>
                </div>

                <div class="card">
                    <?php 
                    // LOGIKA HITUNG IPK OTOMATIS
                    $q_nilai = mysqli_query($conn, "SELECT n.nilai_akhir, mk.sks FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id = mk.id WHERE n.mahasiswa_nim='$nim'");
                    
                    $tot_sks_ipk = 0;
                    $tot_bobot = 0;
                    
                    while($n = mysqli_fetch_assoc($q_nilai)){
                        $sks = $n['sks'];
                        $grade = $n['nilai_akhir'];
                        $bobot = 0;
                        
                        // Konversi Nilai Huruf ke Angka
                        if($grade == 'A') $bobot = 4;
                        elseif($grade == 'B') $bobot = 3;
                        elseif($grade == 'C') $bobot = 2;
                        elseif($grade == 'D') $bobot = 1;
                        else $bobot = 0;
                        
                        $tot_sks_ipk += $sks;
                        $tot_bobot += ($sks * $bobot);
                    }
                    
                    // Hindari pembagian dengan nol
                    $ipk = ($tot_sks_ipk > 0) ? number_format($tot_bobot / $tot_sks_ipk, 2) : "0.00";
                    ?>
                    <h4>IPK Semester</h4>
                    <div class="value" style="color:#10b981;"><?php echo $ipk; ?></div>
                </div>

                <div class="card">
                    <?php
                    $q_total = mysqli_query($conn, "SELECT COUNT(*) as jum FROM absensi WHERE mahasiswa_nim='$nim'");
                    $d_total = mysqli_fetch_assoc($q_total); $total_absen = $d_total['jum'];
                    $q_hadir = mysqli_query($conn, "SELECT COUNT(*) as jum FROM absensi WHERE mahasiswa_nim='$nim' AND status='Hadir'");
                    $d_hadir = mysqli_fetch_assoc($q_hadir); $jum_hadir = $d_hadir['jum'];
                    $persen = ($total_absen > 0) ? round(($jum_hadir / $total_absen) * 100) : 0;
                    ?>
                    <h4>Kehadiran</h4>
                    <div class="value" style="color:#f59e0b;"><?php echo $persen; ?>%</div>
                </div>
            </div>

            <?php 
            $q_pending = mysqli_query($conn, "SELECT t.* FROM tugas t JOIN nilai n ON t.mata_kuliah_id = n.mata_kuliah_id WHERE n.mahasiswa_nim = '$nim' AND t.deadline >= NOW() AND t.id NOT IN (SELECT tugas_id FROM submission_tugas WHERE mahasiswa_nim='$nim')");
            if(mysqli_num_rows($q_pending) > 0): ?>
            <div class="alert alert-danger">⚠️ <strong>Perhatian!</strong> Ada <?php echo mysqli_num_rows($q_pending); ?> tugas aktif yang belum dikumpul.</div>
            <?php endif; ?>

            <div class="card" style="margin-top:20px;">
                <div style="margin-bottom:15px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
                    <h4 style="margin:0;">📅 Jadwal Kuliah Semester Ini</h4>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Mata Kuliah</th>
                                <th>SKS</th>
                                <th>Jadwal & Lokasi</th>
                                <th>Dosen</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q_jadwal = mysqli_query($conn, "SELECT mk.*, d.nama as nama_dosen FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id = mk.id LEFT JOIN dosen d ON mk.dosen_pengampu_nidn = d.nidn WHERE n.mahasiswa_nim='$nim' ORDER BY mk.hari DESC");
                            
                            if(mysqli_num_rows($q_jadwal) > 0): while($j = mysqli_fetch_assoc($q_jadwal)): ?>
                                <tr>
                                    <td><span class="badge bg-info"><?php echo $j['kode_mk']; ?></span></td>
                                    <td style="font-weight:600; color:#1e293b;">
                                        <?php echo $j['nama_mk']; ?>
                                        <div style="font-size:0.8rem; color:#64748b; font-weight:normal;">Kelas: <?php echo !empty($j['nama_kelas']) ? $j['nama_kelas'] : '-'; ?></div>
                                    </td>
                                    <td><?php echo $j['sks']; ?></td>
                                    <td>
                                        <?php if(!empty($j['hari'])): ?>
                                            <div class="jadwal-waktu">📅 <?php echo $j['hari']; ?>, <?php echo $j['jam_kuliah']; ?></div>
                                            <div class="jadwal-lokasi">📍 <?php echo $j['ruangan']; ?> (Lt. <?php echo $j['lantai']; ?>)</div>
                                        <?php else: ?>
                                            <span style="color:#94a3b8; font-style:italic;">Belum terjadwal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $j['nama_dosen']; ?></td>
                                </tr>
                            <?php endwhile; else: ?><tr><td colspan="5" style="text-align:center;">Belum ada mata kuliah diambil.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif($page=='profile'): ?>
            <div class="profile-container">
                <div class="profile-card">
                    <div class="profile-bg-decor"></div>
                    <div class="profile-avatar-wrapper">
                        <?php $foto = !empty($data['foto_profil']) ? $data['foto_profil'] : 'https://ui-avatars.com/api/?name='.urlencode($data['nama']).'&background=random&color=fff&size=200'; ?>
                        <img src="<?php echo $foto; ?>" alt="Avatar" class="profile-avatar">
                    </div>
                    <h3 class="profile-name"><?php echo $data['nama']; ?></h3>
                    <span class="profile-role">Mahasiswa Aktif</span>
                    <div style="color:#64748b; font-size:0.9rem; margin-bottom:10px;"><?php echo $nim; ?></div>
                    <div style="color:#64748b; font-size:0.9rem; margin-bottom:20px;"><?php echo $data['nama_prodi']; ?></div>
                    
                    <div class="profile-stats">
                        <div class="stat-box">
                            <?php $sks_tot = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(mk.sks) as tot FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id=mk.id WHERE n.mahasiswa_nim='$nim'")); ?>
                            <h3><?php echo $sks_tot['tot'] ? $sks_tot['tot'] : 0; ?></h3>
                            <span>Total SKS</span>
                        </div>
                        <?php 
                        // Hitung ulang untuk profil (bisa dipisah ke fungsi helper kalau mau lebih rapi)
                        $q_nilai_prof = mysqli_query($conn, "SELECT n.nilai_akhir, mk.sks FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id = mk.id WHERE n.mahasiswa_nim='$nim'");
                        $t_sks = 0; $t_bobot = 0;
                        while($n = mysqli_fetch_assoc($q_nilai_prof)){
                            $g = $n['nilai_akhir']; $b=0;
                            if($g=='A')$b=4; elseif($g=='B')$b=3; elseif($g=='C')$b=2; elseif($g=='D')$b=1;
                            $t_sks += $n['sks']; $t_bobot += ($n['sks']*$b);
                        }
                        $ipk_prof = ($t_sks>0)?number_format($t_bobot/$t_sks, 2):"0.00";
                        ?>
                        <div class="stat-box"><h3><?php echo $ipk_prof; ?></h3><span>IPK</span></div>
                    </div>
                </div>

                <div class="profile-edit-card">
                    <h4 class="section-title">✏️ Update Biodata Diri</h4>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-grid">
                            <div class="form-group"><label>NIM (Permanen)</label><input type="text" class="input-field" value="<?php echo $nim; ?>" disabled style="background:#f8fafc;"></div>
                            <div class="form-group"><label>Program Studi</label><input type="text" class="input-field" value="<?php echo $data['nama_prodi']; ?>" disabled style="background:#f8fafc;"></div>
                            <div class="form-group"><label>Email Mahasiswa</label><input type="email" name="email" class="input-field" value="<?php echo isset($data['email'])?$data['email']:''; ?>" placeholder="email@mahasiswa.usu.ac.id"></div>
                            <div class="form-group"><label>No. WhatsApp</label><input type="text" name="no_hp" class="input-field" value="<?php echo isset($data['no_hp'])?$data['no_hp']:''; ?>" placeholder="08..."></div>
                            <div class="form-group full-width"><label>Alamat Domisili</label><textarea name="alamat" class="input-field" rows="2"><?php echo isset($data['alamat'])?$data['alamat']:''; ?></textarea></div>
                            <div class="full-width"><h4 class="section-title" style="margin-top:20px;">🔐 Ganti Password & Foto</h4></div>
                            <div class="form-group"><label>Password Baru</label><input type="password" name="password_baru" class="input-field" placeholder="Biarkan kosong jika tetap"></div>
                             <div class="form-group"><label>Upload Foto Baru</label><div class="file-upload-wrapper" onclick="document.getElementById('foto_mhs').click()"><span style="font-size:1.5rem;">📁</span> Upload<input type="file" name="foto" id="foto_mhs" style="display:none;" onchange="alert('File dipilih: ' + this.files[0].name)"></div></div>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary" style="margin-top:25px; width:100%;">💾 Simpan Perubahan</button>
                    </form>
                </div>
            </div>

        <?php elseif($page=='krs'): ?>
            <div class="grid-3">
                <div class="form-box" style="grid-column: span 3;">
                    <h4 class="section-title">Mata Kuliah Yang Diambil</h4>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>Kode</th><th>Nama Mata Kuliah</th><th>SKS</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php $q=mysqli_query($conn,"SELECT n.mata_kuliah_id, mk.kode_mk, mk.nama_mk, mk.sks FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id=mk.id WHERE n.mahasiswa_nim='$nim'");
                                while($r=mysqli_fetch_assoc($q)): ?>
                                <tr><td><?php echo $r['kode_mk']; ?></td><td><?php echo $r['nama_mk']; ?></td><td><?php echo $r['sks']; ?></td>
                                <td><a href="?batalkan_mk=<?php echo $r['mata_kuliah_id']; ?>" class="badge bg-danger" onclick="return confirm('Yakin ingin membatalkan MK ini?')">Batalkan</a></td></tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <h4 class="section-title" style="margin-top:30px;">Katalog Mata Kuliah Tersedia</h4>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>Kode</th><th>Nama MK</th><th>SKS</th><th>Semester</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php $q=mysqli_query($conn,"SELECT * FROM mata_kuliah ORDER BY semester ASC"); while($r=mysqli_fetch_assoc($q)): ?>
                                <tr><td><?php echo $r['kode_mk']; ?></td><td><?php echo $r['nama_mk']; ?></td><td><?php echo $r['sks']; ?></td><td>Semester <?php echo $r['semester']; ?></td>
                                <td><form method="POST"><input type="hidden" name="mk_id" value="<?php echo $r['id']; ?>"><button type="submit" name="ambil_krs" class="badge bg-info" style="border:none; cursor:pointer;">Ambil +</button></form></td></tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php elseif($page=='khs'): ?>
            <div class="card">
                <h4 style="margin-bottom:20px;">Kartu Hasil Studi (KHS)</h4>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Mata Kuliah</th><th>Tugas</th><th>UTS</th><th>UAS</th><th>Nilai Akhir</th></tr></thead>
                        <tbody>
                            <?php $q=mysqli_query($conn,"SELECT n.*, mk.nama_mk FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id=mk.id WHERE n.mahasiswa_nim='$nim'");
                            while($r=mysqli_fetch_assoc($q)): ?>
                            <tr><td style="font-weight:600;"><?php echo $r['nama_mk']; ?></td><td><?php echo $r['tugas']; ?></td><td><?php echo $r['uts']; ?></td><td><?php echo $r['uas']; ?></td>
                            <td><span style="font-weight:bold; color:<?php echo ($r['nilai_akhir']=='A' || $r['nilai_akhir']=='B') ? '#166534' : '#b91c1c'; ?>"><?php echo $r['nilai_akhir']; ?></span></td></tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif($page=='absensi'): ?>
            <?php 
            $action = isset($_GET['action']) ? $_GET['action'] : 'list';
            if ($action == 'list'):
            ?>
                <div class="card">
                    <div style="margin-bottom:15px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
                        <h4 style="margin:0;">📅 Rekap Kehadiran Per Mata Kuliah</h4>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Mata Kuliah</th>
                                    <th style="text-align:center">Hadir</th>
                                    <th style="text-align:center">Sakit</th>
                                    <th style="text-align:center">Izin</th>
                                    <th style="text-align:center">Alpha</th>
                                    <th style="text-align:center">Persentase</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_rekap = mysqli_query($conn, "SELECT mk.id, mk.nama_mk, 
                                            COUNT(a.id) as total_pertemuan,
                                            SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) as hadir,
                                            SUM(CASE WHEN a.status='Sakit' THEN 1 ELSE 0 END) as sakit,
                                            SUM(CASE WHEN a.status='Izin' THEN 1 ELSE 0 END) as izin,
                                            SUM(CASE WHEN a.status='Alpha' THEN 1 ELSE 0 END) as alpha
                                            FROM absensi a 
                                            JOIN mata_kuliah mk ON a.mata_kuliah_id = mk.id 
                                            WHERE a.mahasiswa_nim='$nim' 
                                            GROUP BY mk.id");
                                $no = 1;
                                if(mysqli_num_rows($q_rekap) > 0):
                                    while($r = mysqli_fetch_assoc($q_rekap)):
                                        $persen = ($r['total_pertemuan'] > 0) ? round(($r['hadir'] / $r['total_pertemuan']) * 100) : 0;
                                ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td style="font-weight:600;"><?= $r['nama_mk']; ?></td>
                                    <td style="text-align:center; color:#166534; font-weight:bold;"><?= $r['hadir']; ?></td>
                                    <td style="text-align:center; color:#854d0e;"><?= $r['sakit']; ?></td>
                                    <td style="text-align:center; color:#1e40af;"><?= $r['izin']; ?></td>
                                    <td style="text-align:center; color:#991b1b; font-weight:bold;"><?= $r['alpha']; ?></td>
                                    <td style="text-align:center;">
                                        <span class="badge <?php echo ($persen >= 75) ? 'bg-success' : 'bg-danger'; ?>"><?= $persen; ?>%</span>
                                    </td>
                                    <td>
                                        <a href="?page=absensi&action=detail&mk_id=<?= $r['id']; ?>" class="btn btn-primary btn-sm">Lihat Detail</a>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr><td colspan="8" style="text-align:center;">Belum ada data absensi.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($action == 'detail'): 
                $mk_id = $_GET['mk_id'];
                $mk_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_mk FROM mata_kuliah WHERE id='$mk_id'"));
            ?>
                <div class="card">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                        <div>
                            <h4 style="margin:0;">Detail Kehadiran</h4>
                            <p style="margin:0; color:#64748b;"><?= $mk_info['nama_mk']; ?></p>
                        </div>
                        <a href="?page=absensi" class="btn btn-danger btn-sm">Kembali</a>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th style="text-align:center;">Pertemuan Ke</th>
                                    <th>Tanggal</th>
                                    <th style="text-align:center;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_detail = mysqli_query($conn, "SELECT * FROM absensi WHERE mahasiswa_nim='$nim' AND mata_kuliah_id='$mk_id' ORDER BY pertemuan_ke ASC");
                                while($d = mysqli_fetch_assoc($q_detail)):
                                ?>
                                <tr>
                                    <td style="text-align:center; font-weight:bold;"><?= $d['pertemuan_ke']; ?></td>
                                    <td><?= date('d F Y', strtotime($d['tanggal'])); ?></td>
                                    <td style="text-align:center;">
                                        <?php if($d['status']=='Hadir'): ?> <span class="badge bg-success">Hadir</span>
                                        <?php elseif($d['status']=='Sakit'): ?> <span class="badge bg-warning">Sakit</span>
                                        <?php elseif($d['status']=='Izin'): ?> <span class="badge bg-info">Izin</span>
                                        <?php else: ?> <span class="badge bg-danger">Alpha</span> <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        <?php elseif($page=='tugas'): ?>
            <div class="card">
                <h4 style="margin-bottom:20px;">Daftar Tugas Kuliah</h4>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Mata Kuliah</th><th>Detail Tugas</th><th>Deadline</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php 
                            $q = mysqli_query($conn, "SELECT t.*, mk.nama_mk FROM tugas t JOIN mata_kuliah mk ON t.mata_kuliah_id = mk.id JOIN nilai n ON mk.id = n.mata_kuliah_id WHERE n.mahasiswa_nim = '$nim' ORDER BY t.deadline ASC");
                            if(mysqli_num_rows($q) > 0): while($r = mysqli_fetch_assoc($q)): 
                                    $cek = mysqli_query($conn, "SELECT * FROM submission_tugas WHERE tugas_id='".$r['id']."' AND mahasiswa_nim='$nim'");
                                    $sub = mysqli_fetch_assoc($cek); $is_sub = ($sub != null); ?>
                            <tr>
                                <td style="font-weight:600;"><?php echo $r['nama_mk']; ?></td>
                                <td><strong><?php echo $r['judul']; ?></strong><br><small><?php echo $r['deskripsi']; ?></small></td>
                                <td><span style="color:#b91c1c; font-weight:bold;"><?php echo date('d M Y', strtotime($r['deadline'])); ?></span></td>
                                <td><?php if($is_sub): ?><span class="badge bg-success">Sudah Dikumpul</span><?php else: ?><span class="badge bg-danger">Belum</span><?php endif; ?></td>
                                <td>
                                    <form method="POST" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:5px;">
                                        <input type="hidden" name="tugas_id" value="<?php echo $r['id']; ?>">
                                        <input type="file" name="file_tugas" required style="font-size:0.75rem;">
                                        <button type="submit" name="upload_tugas" class="btn-upload"><?php echo $is_sub ? 'Revisi' : 'Upload'; ?></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; else: ?><tr><td colspan="5" style="text-align:center;">Tidak ada tugas aktif.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif($page=='prestasi'): ?>
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                    <h4 style="margin:0;">🏆 Riwayat Prestasi Saya</h4>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Prestasi</th>
                                <th>Tingkat</th>
                                <th>Tahun</th>
                                <th>Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q_pres = mysqli_query($conn, "SELECT * FROM prestasi WHERE mahasiswa_nim='$nim' ORDER BY tahun DESC");
                            $no = 1;
                            if(mysqli_num_rows($q_pres) > 0):
                                while($p = mysqli_fetch_assoc($q_pres)):
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td style="font-weight:bold; color:#1e293b;"><?php echo $p['nama_prestasi']; ?></td>
                                <td>
                                    <?php 
                                    if($p['tingkat'] == 'Internasional') echo '<span class="badge bg-warning">Internasional</span>';
                                    elseif($p['tingkat'] == 'Nasional') echo '<span class="badge bg-info">Nasional</span>';
                                    else echo '<span class="badge" style="background:#cbd5e1; color:#334155;">Lokal</span>';
                                    ?>
                                </td>
                                <td><?php echo $p['tahun']; ?></td>
                                <td><?php echo $p['deskripsi']; ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="5" style="text-align:center; padding:30px;">Belum ada data prestasi yang tercatat.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif($page=='bantuan'): ?>
            <div class="grid-3">
                <div class="form-box" style="grid-column: span 2;">
                    <h4 class="section-title">📨 Kirim Laporan / Bantuan ke Prodi</h4>
                    <form method="POST">
                        <div class="form-group"><label>Judul Laporan</label><input type="text" name="judul" class="input-field" placeholder="Masalah..." required></div>
                        <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" class="input-field" style="height:150px;" required></textarea></div>
                        <button type="submit" name="kirim_bantuan" class="btn btn-primary">Kirim</button>
                    </form>
                </div>
                <div class="card">
                    <h4 class="section-title">Riwayat Laporan</h4>
                    <?php $q_b=mysqli_query($conn, "SELECT * FROM bantuan WHERE user_id='{$_SESSION['user_id']}' ORDER BY tanggal DESC");
                    while($b=mysqli_fetch_assoc($q_b)): ?>
                    <div style="border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:10px;">
                        <strong><?php echo $b['judul']; ?></strong><br><small class="text-muted"><?php echo date('d/m/Y', strtotime($b['tanggal'])); ?></small><br>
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