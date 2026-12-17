<?php

defined('BASEPATH') OR exit('No direct script access allowed');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Rest_post extends CI_Controller {

    function __construct() {
        parent::__construct();
        $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*';
        header('Access-Control-Allow-Origin: ' . $origin);
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Allow-Methods: PUT, GET, POST, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Origin, Content-Type, Authorization, Accept, X-Requested-With, x-xsrf-token, X-CSRF-Token, token");
        header("Access-Control-Max-Age: 86400");
        header("Content-Type: application/json; charset=utf-8");

        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        $this->load->model('user/api/post_model', 'post');
        $this->load->model('user/api/Operasional_api_model', 'op_api');

        require APPPATH.'libraries/phpmailer/src/Exception.php';
        require APPPATH.'libraries/phpmailer/src/PHPMailer.php';
        require APPPATH.'libraries/phpmailer/src/SMTP.php';
    }

    function index() {
        $config = array(
            'name'      => 'Carvellonic',
            'website'   => 'https://carvellonic.com'
        );
        echo json_encode($config);
    }

    function signin() {
        $postjson = json_decode(file_get_contents('php://input'), true);
        $data = $this->post->signin($postjson);
        echo $data;
    }

    function post_attendance() {
        $postjson = json_decode(file_get_contents('php://input'), true);
        $data = $this->post->post_attendance($postjson);
        echo $data;
    }

    function attendance() {
        $postjson = json_decode(file_get_contents('php://input'), true);
        $data = $this->post->attendance($postjson);
        echo $data;
    }

    function attendance_lembur() {
        $postjson = json_decode(file_get_contents('php://input'), true);
        $data = $this->post->attendance_lembur($postjson);
        echo $data;
    }

    function add_izin() {
        $postjson = json_decode(file_get_contents('php://input'), true);
        $data = $this->post->add_izin($postjson);
        echo $data;
    }

    function edit_izin() {
        $postjson = json_decode(file_get_contents('php://input'), true);
        $data = $this->post->edit_izin($postjson);
        echo $data;
    }

    function del_izin() {
        $postjson = json_decode(file_get_contents('php://input'), true);
        $data = $this->post->del_izin($postjson);
        echo $data;
    }

    function add_lembur() {
        $postjson = json_decode(file_get_contents('php://input'), true);
        $data = $this->post->add_lembur($postjson);
        echo $data;
    }

    function del_lembur() {
        $postjson = json_decode(file_get_contents('php://input'), true);
        $data = $this->post->del_lembur($postjson);
        echo $data;
    }

    function reset_absen() {
        $postjson = json_decode(file_get_contents('php://input'), true);
        $data = $this->post->reset_absen($postjson);
        echo $data;
    }

    private function _read_json_payload() {
        $raw = @file_get_contents('php://input');
        if (!empty($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        if (!empty($_POST) && is_array($_POST)) {
            return $_POST;
        }
        return array();
    }

    function face_register() {
        try {
            $postjson = $this->_read_json_payload();
            echo $this->post->face_register($postjson);
        } catch (\Throwable $e) {
            echo json_encode(array('status' => false, 'msg' => 'Terjadi kesalahan server saat menyimpan biometrik: ' . $e->getMessage()));
        }
    }

    function face_get_descriptors() {
        try {
            $postjson = $this->_read_json_payload();
            echo $this->post->face_get_descriptors($postjson);
        } catch (\Throwable $e) {
            echo json_encode(array('status' => false, 'msg' => 'Terjadi kesalahan server saat mengambil data biometrik: ' . $e->getMessage()));
        }
    }

    function face_status() {
        try {
            $postjson = $this->_read_json_payload();
            echo $this->post->face_status($postjson);
        } catch (\Throwable $e) {
            echo json_encode(array('status' => false, 'msg' => 'Terjadi kesalahan server saat mengecek status biometrik: ' . $e->getMessage()));
        }
    }

    function tugas_dashboard() {
        try {
            $postjson = $this->_read_json_payload();
            echo $this->op_api->tugas_dashboard($postjson);
        } catch (\Throwable $e) {
            echo json_encode(array('status' => false, 'is_operasional' => false, 'msg' => 'Gagal memuat tugas operasional: ' . $e->getMessage()));
        }
    }

    function tugas_submit() {
        try {
            $postjson = $this->_read_json_payload();
            echo $this->op_api->tugas_submit($postjson);
        } catch (\Throwable $e) {
            echo json_encode(array('status' => false, 'msg' => 'Gagal mengirim bukti tugas: ' . $e->getMessage()));
        }
    }

    function tugas_custom() {
        try {
            $postjson = $this->_read_json_payload();
            echo $this->op_api->tugas_custom($postjson);
        } catch (\Throwable $e) {
            echo json_encode(array('status' => false, 'msg' => 'Gagal menyimpan tugas tambahan: ' . $e->getMessage()));
        }
    }

    function ibadah_submit() {
        try {
            $postjson = $this->_read_json_payload();
            echo $this->op_api->ibadah_submit($postjson);
        } catch (\Throwable $e) {
            echo json_encode(array('status' => false, 'msg' => 'Gagal mengirim laporan ibadah: ' . $e->getMessage()));
        }
    }

    function tugas_rekap_harian() {
        try {
            $postjson = $this->_read_json_payload();
            echo $this->op_api->tugas_rekap_harian($postjson);
        } catch (\Throwable $e) {
            echo json_encode(array('status' => false, 'msg' => 'Gagal menyusun rekap harian: ' . $e->getMessage()));
        }
    }

    function tugas_riwayat() {
        try {
            $postjson = $this->_read_json_payload();
            echo $this->op_api->tugas_riwayat($postjson);
        } catch (\Throwable $e) {
            echo json_encode(array('status' => false, 'is_operasional' => false, 'msg' => 'Gagal memuat riwayat tugas: ' . $e->getMessage()));
        }
    }

    //Masukan function selanjutnya disini
}
?>