<?php
  require_once('../config.php');
  $exp_category_dc = mysqli_query($conn, "SELECT product_id FROM inventario WHERE (bodega + anden + pasillo + filtrado + segundo_piso + sala) > 0 GROUP BY product_id ORDER BY SUM(bodega + anden + pasillo + filtrado + segundo_piso + sala) DESC LIMIT 10");
  $exp_amt_dc = mysqli_query($conn, "SELECT SUM(bodega + anden + pasillo + filtrado + segundo_piso + sala) AS total_acumulado FROM inventario WHERE (bodega + anden + pasillo + filtrado + segundo_piso + sala) > 0 GROUP BY product_id ORDER BY total_acumulado DESC LIMIT 10");
 
  
  $exp_date_line = mysqli_query($conn, "SELECT DATE(date_created) AS date_created FROM inventario_list GROUP BY date_created ORDER BY date_created DESC LIMIT 10");
  $exp_amt_line = mysqli_query($conn, "SELECT SUM(acumulado) as total FROM inventario_list GROUP BY date_created ORDER BY date_created  LIMIT 10");

?>
<style>
h1 {
  text-align: center;
}

h2 {
  text-align: left;
}

h3 {
  text-align: right;
}
</style>
<h1>Bienvenido a <?php echo $_settings->info('name') ?></h1>
<hr>
<div class="row">
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-success elevation-1"><i class="fas fa-file-invoice-dollar"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">Inventario</span>
            <span class="info-box-number text-right">
                <?php
                    echo $conn->query("SELECT COUNT(DISTINCT id) as total FROM historico WHERE estado != 2")->fetch_assoc()['total'];
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-lightblue elevation-1"><i class="fas fa-th-list"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">Cargas Masivas</span>
            <span class="info-box-number text-right">
                <?php
                    echo $conn->query("SELECT COUNT(*) as total FROM historico WHERE estado != 2")->fetch_assoc()['total'];
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>    
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-teal elevation-1"><i class="fas fa-users"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">Productos</span>
            <span class="info-box-number text-right">
                <?php
                    echo $conn->query("SELECT COUNT(*) as total FROM productos WHERE activo = 1")->fetch_assoc()['total'];
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>   
</div>

<hr>
   <div class="container-fluid">
        <div class="row">
          <div class="col-md">
            <div class="card">
              <div class="card-header">
                <h5 class="card-title text-center">Consolidado Productos en Inventario</h5>
              </div>
              <div class="card-body">
                <canvas id="expense_category_pie" height="150"></canvas>
              </div>
            </div>
          </div>
          <div class="col-md">
            <div class="card">
              <div class="card-header">
                <h5 class="card-title text-center">Productos Inventariados por Fecha</h5>
              </div>
              <div class="card-body">
                <canvas id="expense_line" height="150"></canvas>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  <!-- Bootstrap core JavaScript -->
  <script src="js/jquery.slim.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script src="js/Chart.min.js"></script>
<!-- Menu Toggle Script -->
  <script>
    $("#menu-toggle").click(function(e) {
      e.preventDefault();
      $("#wrapper").toggleClass("toggled");
    });
  </script>
  <script>
    //feather.replace()
  </script>
  <script>

    var ctx = document.getElementById('expense_category_pie').getContext('2d');
    var myChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: [<?php while ($a = mysqli_fetch_array($exp_category_dc)) {
                    echo '"' . $a['product_id'] . '",';
                  } ?>],
        datasets: [{
          label: 'Acumulados por código de Producto',
          data: [<?php while ($b = mysqli_fetch_array($exp_amt_dc)) {
                    echo '"' . $b['total_acumulado'] . '",';
                  } ?>],
          backgroundColor: [
            '#6f42c1',
            '#dc3545',
            '#28a745',
            '#007bff',
            '#ffc107',
            '#20c997',
            '#17a2b8',
            '#fd7e14',
            '#e83e8c',
            '#6610f2'
          ],
          borderWidth: 1
        }]
      }
    });
    var line = document.getElementById('expense_line').getContext('2d');
    var myChart = new Chart(line, {
      type: 'line',
      data: {
        labels: [<?php while ($c = mysqli_fetch_array($exp_date_line)) {
                    echo '"' . $c['date_created'] . '",';
                  } ?>],
        datasets: [{
          label: 'Inventario por Fecha',          
          data: [<?php while ($d = mysqli_fetch_array($exp_amt_line)) {
                    echo '"' . $d['total'] . '",';
                  } ?>],
          borderColor: [
            '#adb5bd'
          ],
          backgroundColor: [
            '#6f42c1',
            '#dc3545',
            '#28a745',
            '#007bff',
            '#ffc107',
            '#20c997',
            '#17a2b8',
            '#fd7e14',
            '#e83e8c',
            '#6610f2'
          ],
          fill: false,
          borderWidth: 2
        }]
      }
    });
  </script>

