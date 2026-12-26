<?php 
//memulai session atau melanjutkan session yang sudah ada
session_start(); 
//menyertakan code dari file koneksi
include "koneksi.php";
//check jika sudah ada user yang login arahkan ke halaman admin
if (isset($_SESSION['username'])) { 
	header("location:admin.php");
	exit;
}

//check apakah ada request dengan method POST yang dilakukan
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // ambil nilai input 
    $userInput = $_POST['user'] ?? '';
    $passInput = $_POST['pass'] ?? '';

    // Cek username kosong
    if ($userInput == "") {
        $error = "Username tidak boleh kosong!";
    }
    // Cek password kosong
    elseif ($passInput == "") {
        $error = "Password tidak boleh kosong!";
    }
    //jika lolos semua validasi
    else {
        $username = $userInput; 
        $password = md5($passInput); //menggunakan fungsi enkripsi md5 supaya sama dengan password yang tersimpan di database

        //prepared statement
        $stmt = $conn->prepare("SELECT * 
                                FROM user 
                                WHERE username=? AND password=?");

        //parameter binding 
        $stmt->bind_param("ss", $username, $password); //username string dan password string
        
        //database executes the statement
        $stmt->execute();
        
        //menampung hasil eksekusi
        $hasil = $stmt->get_result();
        
        //mengambil baris dari hasil sebagai array asosiatif
        $row = $hasil->fetch_array(MYSQLI_ASSOC);

        //check apakah ada baris hasil data user yang cocok
        if (!empty($row)) { 
            //jika data ada (berhasil), alihkan ke halaman admin
            $_SESSION['username'] = $username; //simpan variable username dalam session
            header("location:admin.php");
            exit;
        } else {
            //jika data tidak ada (gagal), tetap di halaman login
            $error = "Username dan Password Salah";
        }
    }
}
?>

<!doctype html>
<html lang="id" data-bs-theme="light">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login | My Daily Journal</title>
    <link rel="icon" href="aku dan kimo.jpeg" />
    <script>
      (function () {
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
      })();
    </script>
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"
    />

    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
      crossorigin="anonymous"
    />
  </head>
  <body class="bg-primary-subtle">
    <div class="position-fixed top-0 end-0 p-3">
      <button type="button" id="themeToggle" class="btn btn-sm btn-outline-primary rounded-pill px-3" title="Ganti Tema Gelap/Terang" aria-label="Ganti Tema Gelap/Terang">
        <i id="themeIcon" class="bi bi-moon-stars-fill"></i>
      </button>
    </div> 
    <div class="container mt-5 pt-5">
    <div class="row">
        <div class="col-12 col-sm-8 col-md-6 m-auto">
            <div class="card border-0 shadow rounded-5">
                <div class="card-body">
              <div class="text-center mb-3">
                <i class="bi bi-person-circle h1 display-4"></i>
                <p>My Daily Journal</p>
                <hr />
              </div>
              <form action="" method="post" id="loginForm">
                <input
                  type="text"
                  name="user"
                  id="user"
                  class="form-control my-4 py-2 rounded-4"
                  placeholder="Username"
                />
                
                <input
                  type="password"
                  name="pass"
                  id="pass"
                  class="form-control my-4 py-2 rounded-4"
                  placeholder="Password"
                />
                
                <div class="text-center my-3 d-grid">
                  <button type="submit" class="btn btn-primary rounded-4">Login</button>
                </div>
              </form>
              <?php if (!empty($error)): ?>
                <div class="alert alert-danger text-center mt-3 mb-0 py-2 rounded-4" role="alert">
                  <?= htmlspecialchars($error) ?>
                </div>
              <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script> 
  document.getElementById("loginForm").addEventListener("submit", function(event) {
      const user = document.getElementById("user").value.trim();
      const pass = document.getElementById("pass").value.trim();  

      // Cek username kosong
      if (user === "") {
          alert("Username tidak boleh kosong!");
          event.preventDefault(); // stop submit (stop kirim data dari form ke server)
          return;
      }
      // Cek password kosong
      if (pass === "") {
          alert("Password tidak boleh kosong!");
          event.preventDefault(); // stop submit (stop kirim data dari form ke server)
          return;
      }

      // Jika lolos semua validasi, form akan submit (kirim data dari form ke server)
  });
</script> 
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
      crossorigin="anonymous"
    ></script>
    <script>
      (function () {
        const html = document.documentElement;
        const btn = document.getElementById('themeToggle');
        const icon = document.getElementById('themeIcon');

        function applyThemeIcon(theme) {
          if (theme === 'dark') {
            icon.className = 'bi bi-sun-fill';
            btn.title = 'Mode Terang';
          } else {
            icon.className = 'bi bi-moon-stars-fill';
            btn.title = 'Mode Gelap';
          }
        }

        applyThemeIcon(html.getAttribute('data-bs-theme') || 'light');

        btn.addEventListener('click', function () {
          const nextTheme = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
          html.setAttribute('data-bs-theme', nextTheme);
          localStorage.setItem('theme', nextTheme);
          applyThemeIcon(nextTheme);
        });
      })();
    </script> 
  </body>
</html>