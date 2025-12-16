<?php
session_start();
include 'koneksi.php';

// Cek Keamanan
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'orang_tua') { 
    header("Location: index.php"); 
    exit; 
}

// Ambil data Orang Tua
$data = get_user_data($conn, $_SESSION['user_id'], 'orang_tua');
$id_ortu = $data['id'];

// Ambil Data Anak
$q_anak = mysqli_query($conn, "SELECT * FROM mahasiswa WHERE orang_tua_id = '$id_ortu'");
$anak = mysqli_fetch_assoc($q_anak);

// LOGIKA KIRIM BANTUAN (PELAPORAN)
if (isset($_POST['kirim_bantuan'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $desc = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    mysqli_query($conn, "INSERT INTO bantuan (user_id, role, judul, deskripsi) VALUES ('{$_SESSION['user_id']}', 'orang_tua', '$judul', '$desc')");
    echo "<script>alert('Pesan berhasil dikirim ke Prodi!'); window.location='?page=bantuan';</script>";
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Portal Orang Tua</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .rekap-box { display: flex; gap: 15px; margin-bottom: 20px; }
        .rekap-item { flex: 1; background: #f8fafc; padding: 10px; border-radius: 8px; text-align: center; border: 1px solid #e2e8f0; }
        .rekap-item strong { display: block; font-size: 1.2rem; color: #1e293b; }
        .rekap-item span { font-size: 0.8rem; color: #64748b; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-info { background: #e0f2fe; border: 1px solid #bae6fd; color: #0284c7; }
    </style>
</head>
<body>

<div class="dashboard">
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>MONITORING</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="?page=dashboard" class="menu-link <?php echo $page=='dashboard'?'active':''; ?>">📊 Dashboard</a></li>
            <li><a href="?page=nilai" class="menu-link <?php echo $page=='nilai'?'active':''; ?>">📜 Nilai Anak</a></li>
            <li><a href="?page=absensi" class="menu-link <?php echo $page=='absensi'?'active':''; ?>">📅 Kehadiran</a></li>
            <li><a href="?page=prestasi" class="menu-link <?php echo $page=='prestasi'?'active':''; ?>">🏆 Prestasi Anak</a></li>
            <li><a href="?page=bantuan" class="menu-link <?php echo $page=='bantuan'?'active':''; ?>">🆘 Hubungi Prodi</a></li>
            <li><a href="logout.php" class="menu-link logout">🚪 Keluar</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <h3>Halo, Bapak/Ibu <?php echo $data['nama']; ?></h3>
        </div>
        
        <?php if($anak): ?>
            <div class="alert alert-info">
                Memantau Mahasiswa: <strong><?php echo $anak['nama']; ?></strong> (NIM: <?php echo $anak['nim']; ?>)
            </div>
        <?php else: ?>
            <div class="alert" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca;">
                ⚠️ Data anak belum terhubung. Silakan hubungi admin prodi.
            </div>
        <?php endif; ?>

        <?php if($page=='dashboard'): ?>
             <div class="card">
                <h4>📌 Informasi Kampus untuk Orang Tua</h4>
                <?php $q=mysqli_query($conn,"SELECT * FROM pengumuman WHERE target_role IN ('semua') ORDER BY tanggal DESC"); 
                while($n=mysqli_fetch_assoc($q)): ?>
                <div style="background:#f8fafc; border-left:4px solid #3b82f6; padding:15px; margin-bottom:10px; border-radius:4px;">
                    <div style="font-weight:bold; color:#1e3a8a; display:flex; justify-content:space-between;">
                        <?php echo $n['judul']; ?> 
                        <small style="color:#64748b; font-weight:normal;"><?php echo date('d M Y', strtotime($n['tanggal'])); ?></small>
                    </div>
                    <p style="margin-top:5px; color:#334155;"><?php echo $n['isi']; ?></p>
                </div>
                <?php endwhile; ?>
            </div>
            
            <div class="card" style="margin-top:20px;">
                <h4>ℹ️ Bantuan Orang Tua</h4>
                <p>Jika ada pertanyaan mengenai akademik putra/putri Anda, silakan gunakan menu <strong>Hubungi Prodi</strong> atau datang langsung ke kampus pada jam kerja (08.00 - 16.00 WIB).</p>
            </div>

        <?php elseif($page=='nilai'): ?>
             <div class="card">
                <h4 style="margin-bottom:20px;">📜 Transkrip Nilai Anak</h4>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Mata Kuliah</th>
                                <th style="text-align:center;">Tugas</th>
                                <th style="text-align:center;">UTS</th>
                                <th style="text-align:center;">UAS</th>
                                <th style="text-align:center;">Nilai Akhir</th>
                            </tr>
                        </thead>
                        <tbody>
                             <?php 
                             if($anak){
                                 $nim=$anak['nim'];
                                 $q=mysqli_query($conn,"SELECT n.*, mk.nama_mk FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id=mk.id WHERE n.mahasiswa_nim='$nim'");
                                 if(mysqli_num_rows($q) > 0){
                                     while($r=mysqli_fetch_assoc($q)){
                                         echo "<tr>
                                            <td style='font-weight:600;'>{$r['nama_mk']}</td>
                                            <td style='text-align:center;'>{$r['tugas']}</td>
                                            <td style='text-align:center;'>{$r['uts']}</td>
                                            <td style='text-align:center;'>{$r['uas']}</td>
                                            <td style='text-align:center; font-weight:bold; color:#10b981; font-size:1.1rem;'>{$r['nilai_akhir']}</td>
                                         </tr>";
                                     }
                                 } else {
                                     echo "<tr><td colspan='5' style='text-align:center; padding:20px;'>Belum ada data nilai.</td></tr>";
                                 }
                             }
                             ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif($page=='absensi'): ?>
            <?php 
            if($anak):
                $nim = $anak['nim'];
                $action = isset($_GET['action']) ? $_GET['action'] : 'list';

                if ($action == 'list'):
                    // Hitung Rekap Total
                    $hadir = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM absensi WHERE mahasiswa_nim='$nim' AND status='Hadir'"));
                    $sakit = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM absensi WHERE mahasiswa_nim='$nim' AND status='Sakit'"));
                    $izin  = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM absensi WHERE mahasiswa_nim='$nim' AND status='Izin'"));
                    $alpha = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM absensi WHERE mahasiswa_nim='$nim' AND status='Alpha'"));
            ?>
                <div class="rekap-box">
                    <div class="rekap-item" style="color:#166534; background:#dcfce7; border-color:#86efac;"><strong><?php echo $hadir; ?></strong><span>Hadir</span></div>
                    <div class="rekap-item" style="color:#854d0e; background:#fef9c3; border-color:#fde047;"><strong><?php echo $sakit; ?></strong><span>Sakit</span></div>
                    <div class="rekap-item" style="color:#1e40af; background:#dbeafe; border-color:#93c5fd;"><strong><?php echo $izin; ?></strong><span>Izin</span></div>
                    <div class="rekap-item" style="color:#991b1b; background:#fee2e2; border-color:#fca5a5;"><strong><?php echo $alpha; ?></strong><span>Alpha</span></div>
                </div>

                <div class="card">
                    <div style="margin-bottom:15px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
                        <h4 style="margin:0;">📅 Rekap Kehadiran Per Mata Kuliah</h4>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Mata Kuliah</th>
                                    <th style="text-align:center">Hadir</th>
                                    <th style="text-align:center">Sakit</th>
                                    <th style="text-align:center">Izin</th>
                                    <th style="text-align:center">Alpha</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_rekap = mysqli_query($conn, "SELECT mk.id, mk.nama_mk, 
                                            SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) as hadir,
                                            SUM(CASE WHEN a.status='Sakit' THEN 1 ELSE 0 END) as sakit,
                                            SUM(CASE WHEN a.status='Izin' THEN 1 ELSE 0 END) as izin,
                                            SUM(CASE WHEN a.status='Alpha' THEN 1 ELSE 0 END) as alpha
                                            FROM absensi a 
                                            JOIN mata_kuliah mk ON a.mata_kuliah_id = mk.id 
                                            WHERE a.mahasiswa_nim='$nim' 
                                            GROUP BY mk.id");
                                if(mysqli_num_rows($q_rekap) > 0):
                                    while($r = mysqli_fetch_assoc($q_rekap)):
                                ?>
                                <tr>
                                    <td style="font-weight:600;"><?= $r['nama_mk']; ?></td>
                                    <td style="text-align:center; color:#166534; font-weight:bold;"><?= $r['hadir']; ?></td>
                                    <td style="text-align:center; color:#854d0e;"><?= $r['sakit']; ?></td>
                                    <td style="text-align:center; color:#1e40af;"><?= $r['izin']; ?></td>
                                    <td style="text-align:center; color:#991b1b; font-weight:bold;"><?= $r['alpha']; ?></td>
                                    <td>
                                        <a href="?page=absensi&action=detail&mk_id=<?= $r['id']; ?>" class="btn btn-primary btn-sm">Lihat Detail</a>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr><td colspan="6" style="text-align:center; padding:20px;">Belum ada data absensi.</td></tr>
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
                                    <td style="text-align:center; font-weight:bold;">#<?= $d['pertemuan_ke']; ?></td>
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
            <?php endif; endif; ?>

        <?php elseif($page=='prestasi'): ?>
            <div class="card">
                <h4 style="margin-bottom:20px;">🏆 Prestasi Anak</h4>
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
                            if($anak):
                                $nim_anak = $anak['nim'];
                                $q_pres = mysqli_query($conn, "SELECT * FROM prestasi WHERE mahasiswa_nim='$nim_anak' ORDER BY tahun DESC");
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
                            <tr><td colspan="5" style="text-align:center; padding:30px;">Belum ada prestasi yang tercatat.</td></tr>
                            <?php endif; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif($page=='bantuan'): ?>
            <div class="form-box">
                <h4 class="section-title">📨 Hubungi / Lapor ke Prodi</h4>
                <p style="margin-bottom:15px; color:#64748b; font-size:0.9rem;">Gunakan formulir ini untuk menanyakan masalah akademik, keuangan, atau kendala lainnya terkait putra/putri Anda.</p>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Judul Pesan</label>
                        <input type="text" name="judul" class="input-field" placeholder="Contoh: Masalah Nilai Semester 3" required>
                    </div>
                    <div class="form-group">
                        <label>Isi Pesan</label>
                        <textarea name="deskripsi" class="input-field" style="height:120px;" placeholder="Jelaskan detail masalahnya..." required></textarea>
                    </div>
                    <button type="submit" name="kirim_bantuan" class="btn btn-primary">Kirim Pesan</button>
                </form>
            </div>

            <div class="card" style="margin-top:20px;">
                <h4 style="margin-bottom:15px;">Riwayat Pesan Terkirim</h4>
                <?php 
                $q_bantuan = mysqli_query($conn, "SELECT * FROM bantuan WHERE user_id='{$_SESSION['user_id']}' ORDER BY tanggal DESC");
                if(mysqli_num_rows($q_bantuan) > 0):
                    while($b = mysqli_fetch_assoc($q_bantuan)): 
                ?>
                <div style="border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:10px;">
                    <div style="display:flex; justify-content:space-between;">
                        <strong><?php echo $b['judul']; ?></strong>
                        <span class="badge <?php echo $b['status']=='Selesai'?'bg-success':'bg-warning'; ?>"><?php echo $b['status']; ?></span>
                    </div>
                    <small style="color:#64748b;"><?php echo date('d M Y, H:i', strtotime($b['tanggal'])); ?></small>
                    <p style="margin-top:5px; color:#475569; font-size:0.95rem;"><?php echo $b['deskripsi']; ?></p>

                    <?php if(!empty($b['balasan'])): ?>
                        <div style="background:#f0fdfa; border-left:4px solid #0f766e; padding:10px; margin-top:10px; border-radius:4px; font-size:0.9rem;">
                            <strong style="color:#0f766e;">💬 Balasan Prodi:</strong><br>
                            <?php echo $b['balasan']; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; else: ?>
                    <p style="text-align:center; color:#94a3b8;">Belum ada pesan terkirim.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>