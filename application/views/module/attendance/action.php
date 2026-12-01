<button type="button" class="btn-close btn-pinned" data-bs-dismiss="modal" aria-label="Close"></button>
<div class="modal-body p-1">
  <?php if ($tipe=='photo') { ?>
  <div class="text-center mb-4">
    <h4 class="role-title mb-2 text-capitalize">Foto Absensi ( <?=$inout;?> )</h4>
  </div>
  <div class="">
    <div class="col-12 mb-1 text-center">
      <?php if ($inout=='in') { ?>
        <?php if ($datas['foto_absen_masuk']!='') { ?>
        <img class="img-fluid rounded border shadow-sm" src="<?=base_url($datas['foto_absen_masuk']);?>" width="300" />
        <?php }else{ ?>
          Tidak ada foto.
        <?php } ?>
      <?php }else if ($inout=='out') { ?>
        <?php if ($datas['foto_absen_keluar']!='') { ?>
        <img class="img-fluid rounded border shadow-sm" src="<?=base_url($datas['foto_absen_keluar']);?>" width="300" />
        <?php }else{ ?>
          Tidak ada foto.
        <?php } ?>
      <?php } ?>

      <?php if (isset($datas['face_status']) && !empty($datas['face_status'])) { ?>
      <div class="mt-3 text-center">
        <?php if ($datas['face_status'] == 'verified' || $datas['face_status'] == 'matched') { ?>
          <span class="badge bg-label-success fs-6"><i class="ti ti-scan me-1"></i> Wajah Terverifikasi Cocok<?php if (!empty($datas['face_similarity_score'])) { $sim_val = floatval($datas['face_similarity_score']); $sim_pct = ($sim_val <= 1.0) ? round($sim_val * 100) : round($sim_val); echo ' (Akurasi: '.$sim_pct.'%)'; } ?></span>
        <?php } else if ($datas['face_status'] == 'mismatch' || $datas['face_status'] == 'unverified') { ?>
          <span class="badge bg-label-danger fs-6"><i class="ti ti-alert-triangle me-1"></i> Wajah Tidak Cocok</span>
        <?php } else { ?>
          <span class="badge bg-label-secondary fs-6">Face Status: <?=htmlspecialchars($datas['face_status']);?></span>
        <?php } ?>
      </div>
      <?php } ?>
    </div>
  </div>
  <?php } ?>
  <?php if ($tipe=='catatan') { ?>
  <div class="text-center mb-4">
    <h4 class="role-title mb-2 text-capitalize">Catatan ( <?=$inout;?> )</h4>
  </div>
  <div class="">
    <div class="col-12 mb-1 text-center ft-16">
      <?php 
        if ($inout=='in') { 
          if ($datas['catatan_masuk']!='') {
            echo $datas['catatan_masuk'];
          }else{
            echo 'Tidak ada catatan.';
          }
        }else if ($inout=='out') {
          if ($datas['catatan_keluar']!='') {
            echo $datas['catatan_keluar'];
          }else{
            echo 'Tidak ada catatan.';
          }
        }
      ?>
    </div>
  </div>
  <?php } ?>
  <?php if ($tipe=='map') { ?>
  <div class="text-center mb-4">
    <h4 class="role-title mb-2 text-capitalize">Koordinat ( <?=$inout;?> )</h4>
  </div>
  <?php 
    if ($inout=='in') { 
      $slat = $datas['latitude_masuk'];
      $slng = $datas['longitude_masuk'];
    }else{
      $slat = $datas['latitude_keluar'];
      $slng = $datas['longitude_keluar'];
    }
  ?>
  <div class="">
    <div class="col-12 mb-1 text-center ft-16">
      <?php if ($slat!='' && $slng!='') { ?>
        <div id="googleMap" style="width:100%;height:400px;"></div>
      <?php }else{ ?>
        Manual
      <?php } ?>
    </div>
  </div>
  
  <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDeY_0v4-MA7fDR8mf9Ssw6_skjyTFGbE0&callback=initMap&v=weekly" defer ></script>
 
  <script type="text/javascript">
    var p_lat = Number('<?=$datas['point_latitude'];?>');
    var p_lng = Number('<?=$datas['point_longitude'];?>');
    var s_lat = Number('<?=$slat;?>');
    var s_lng = Number('<?=$slng;?>');
    console.log(p_lat);
    console.log(p_lng);
    function initMap() {
      const map = new google.maps.Map(document.getElementById("googleMap"), {
        zoom: 15,
        center: { lat: p_lat, lng: p_lng },
        disableDefaultUI: true
      });
      const flightPlanCoordinates = [
        { lat: p_lat, lng: p_lng },
        { lat: s_lat, lng: s_lng }
      ];
      const flightPath = new google.maps.Polyline({
        path: flightPlanCoordinates,
        geodesic: true,
        strokeColor: "#FF0000",
        strokeOpacity: 1.0,
        strokeWeight: 2,
      });

      flightPath.setMap(map);
    }

    window.initMap = initMap;
  </script>
  <?php } ?>
</div>