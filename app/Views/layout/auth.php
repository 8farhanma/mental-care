<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title><?= env('app.name') ?> Login</title>
    <link rel="icon" href="<?= base_url('img/logo.png') ?>">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom fonts for this template-->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">

    <?php // SB Admin 2 look for these pages on top of Bootstrap 5; the dashboard
          // keeps the whole Bootstrap 4 based css/sb-admin-2.min.css ?>
    <link href="<?= base_url('css/auth.css') ?>" rel="stylesheet">
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.1.min.js" integrity="sha256-o88AwQnZB+VDvE9tvIXrMQaPlFFSUTR+nldQm1LuPXQ=" crossorigin="anonymous"></script>

    <!-- Keyboard-shortcut tooltip styles -->
    <style>
        .shortcut-tooltip {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            font-size: 14px;
            z-index: 1000;
            display: none;
        }

        /* Alert styles */
        .alert {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .alert-dismissible .btn-close {
            padding: 1rem;
        }
        .alert.fade {
            transition: opacity 0.3s ease-in-out;
        }
    </style>
</head>

<body class="bg-gradient-grey">

    <?= $this->renderSection('content') ?>
    <!-- Keyboard-shortcut tooltip -->
    <?php if (isset($this->sections['enable_shortcuts']) && $this->sections['enable_shortcuts']): ?>
    <div id="shortcutTooltip" class="shortcut-tooltip">
        Shortcuts: <br>
        Ctrl + L = Login<br>
        Ctrl + R = Register<br>
        Ctrl + F = Forgot Password
    </div>
    <?php endif; ?>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php
    // These pages use the jQuery loaded in <head> and Bootstrap 5 above, and
    // nothing else. Do not include layout/dash/script.php here: it is the
    // dashboard's script set (a second jQuery, Bootstrap 4, DataTables) and
    // replaced the jQuery that page plugins were attached to.
    ?>
    <?= $this->renderSection('page_scripts') ?>

    <!-- Keyboard shortcuts -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (isset($this->sections['enable_shortcuts']) && $this->sections['enable_shortcuts']): ?>
        let tooltipTimeout;
        const tooltip = document.getElementById('shortcutTooltip');

        // Show the shortcut tooltip
        function showTooltip() {
            if (tooltip) {
                tooltip.style.display = 'block';
                clearTimeout(tooltipTimeout);
                tooltipTimeout = setTimeout(() => {
                    tooltip.style.display = 'none';
                }, 2000); // Hide the tooltip after 2 seconds
            }
        }

        // Keyboard shortcut listener
        document.addEventListener('keydown', function(e) {
            // Only react while Ctrl is held
            if (e.ctrlKey) {
                switch(e.key.toLowerCase()) {
                    case 'l': // Ctrl + L: log in
                        e.preventDefault();
                        showTooltip();
                        window.location.href = '<?= base_url('login-user') ?>';
                        break;
                    case 'r': // Ctrl + R: register
                        e.preventDefault();
                        showTooltip();
                        window.location.href = '<?= base_url('register') ?>';
                        break;
                    case 'f': // Ctrl + F: forgot password
                        e.preventDefault();
                        showTooltip();
                        window.location.href = '<?= base_url('forgot-password') ?>';
                        break;
                }
            }
        });

        // Show the tooltip when the mouse is in the bottom-right corner
        const corner = document.createElement('div');
        corner.style.position = 'fixed';
        corner.style.bottom = '0';
        corner.style.right = '0';
        corner.style.width = '50px';
        corner.style.height = '50px';
        corner.style.cursor = 'help';
        document.body.appendChild(corner);

        corner.addEventListener('mouseenter', () => {
            if (tooltip) tooltip.style.display = 'block';
        });

        corner.addEventListener('mouseleave', () => {
            if (tooltip) tooltip.style.display = 'none';
        });
        <?php endif; ?>

        // Inisialisasi alert dismissible
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            // Hide alerts after 5 seconds
            setTimeout(function() {
                if (alert && alert.classList.contains('show')) {
                    alert.classList.remove('show');
                    setTimeout(function() {
                        alert.remove();
                    }, 300);
                }
            }, 5000);
        });
    });
    </script>
</body>

</html>