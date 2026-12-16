<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Menu_model extends CI_Model {

    private static $sidebar_order_synced = false;

    /**
     * Memastikan urutan menu utama pada sidebar menempatkan:
     * Karyawan -> Penggajian -> Tugas Marbot & OB (tepat di bawah Karyawan,
     * di atas menu absensi lainnya). Idempoten dan hanya menulis DB bila perlu.
     */
    public function ensureSidebarOrder() {
        $q = $this->db->query("SELECT menu_id, nama_menu, urutan FROM m_menu WHERE parent IS NULL AND is_active='1' ORDER BY urutan ASC, menu_id ASC");
        if (!$q) {
            return false;
        }
        $rows = $q->result_array();
        if (empty($rows)) {
            return false;
        }

        $findIdx = function($target) use ($rows) {
            $t = strtolower(trim($target));
            foreach ($rows as $idx => $r) {
                if (strtolower(trim((string)$r['nama_menu'])) === $t) {
                    return $idx;
                }
            }
            return null;
        };

        $idx_k = $findIdx('Karyawan');
        $idx_p = $findIdx('Penggajian');
        $idx_t = $findIdx('Tugas Marbot & OB');

        if ($idx_k === null || ($idx_p === null && $idx_t === null)) {
            return false;
        }

        $moved_ids = [];
        $penggajian_row = null;
        $tugas_row = null;
        if ($idx_p !== null) {
            $penggajian_row = $rows[$idx_p];
            $moved_ids[(int)$penggajian_row['menu_id']] = true;
        }
        if ($idx_t !== null) {
            $tugas_row = $rows[$idx_t];
            $moved_ids[(int)$tugas_row['menu_id']] = true;
        }

        $ordered = [];
        foreach ($rows as $r) {
            $mid = (int)$r['menu_id'];
            if (isset($moved_ids[$mid])) {
                continue;
            }
            $ordered[] = $r;
            if ($mid === (int)$rows[$idx_k]['menu_id']) {
                if ($penggajian_row !== null) {
                    $ordered[] = $penggajian_row;
                }
                if ($tugas_row !== null) {
                    $ordered[] = $tugas_row;
                }
            }
        }

        $needs_update = false;
        if (count($ordered) === count($rows)) {
            foreach ($ordered as $i => $r) {
                if ((int)$rows[$i]['menu_id'] !== (int)$r['menu_id'] || (int)$rows[$i]['urutan'] !== ($i + 1)) {
                    $needs_update = true;
                    break;
                }
            }
        } else {
            $needs_update = true;
        }

        if (!$needs_update) {
            return true;
        }

        foreach ($ordered as $i => $r) {
            $new_urutan = $i + 1;
            if ((int)$r['urutan'] !== $new_urutan) {
                $this->db->where('menu_id', (int)$r['menu_id'])->update('m_menu', ['urutan' => $new_urutan]);
            }
        }
        return true;
    }

    public function getMenu() {
        $query = "SELECT * FROM m_menu WHERE parent IS NULL AND is_active='1'";
        return $this->db->query($query)->result_array();
    }

    public function getSubMenu($role_id,$parent) {
        $query = "SELECT * FROM m_menu a LEFT JOIN m_role_access b ON a.menu_id=b.id_menu AND b.id_role='$role_id' WHERE parent='$parent' AND is_active='1'";
        return $this->db->query($query)->result_array();
    }

    public function getSubMenurow($role_id,$parent) {
        $query = "SELECT * FROM m_menu a JOIN m_role_access b ON a.menu_id=b.id_menu WHERE menu_id='$parent' AND b.id_role='$role_id' AND is_active='1'";
        return $this->db->query($query)->num_rows();
    }

    public function showMenu($role_id) {
        if (!self::$sidebar_order_synced) {
            self::$sidebar_order_synced = true;
            $this->ensureSidebarOrder();
        }

        if ($role_id==1 || $role_id==2) {
            $query = "SELECT * FROM m_menu WHERE parent IS NULL AND is_active='1' ORDER BY urutan ASC, menu_id ASC";
            return $this->db->query($query)->result_array();
        }else{
            $haktemp="";
            $hak_a = $this->db->query("SELECT * FROM m_role_access a JOIN m_role b ON a.id_role=b.role_id WHERE id_role='$role_id' AND b.is_status='y' AND b.is_del='n'");
            foreach($hak_a->result_array() as $hak_akses) :
                $haktemp=$haktemp."".$hak_akses['id_menu'].",";
            endforeach;
            $akses_menu=rtrim($haktemp,',');
            $array_akses_menu=explode(',',$akses_menu);

            if ($hak_a->num_rows() > 0) {
                $query = "SELECT * FROM m_menu WHERE parent IS NULL AND is_active='1' AND menu_id IN($akses_menu) ORDER BY urutan ASC, menu_id ASC";
                return $this->db->query($query)->result_array();
            }else{
                return 'no';
            }
        }
    }

    public function showSubMenu($role_id,$parent) {
        if ($role_id==1 || $role_id==2) {
            $query = "SELECT * FROM m_menu WHERE parent='$parent' AND is_active='1' ORDER BY urutan ASC";
            return $this->db->query($query)->result_array();
        }else{
            $haktemp="";
            $hak_a = $this->db->query("SELECT * FROM m_role_access a JOIN m_role b ON a.id_role=b.role_id WHERE id_role='$role_id' AND b.is_status='y' AND b.is_del='n'");
            foreach($hak_a->result_array() as $hak_akses) :
                $haktemp=$haktemp."".$hak_akses['id_menu'].",";
            endforeach;
            $akses_menu=rtrim($haktemp,',');
            $array_akses_menu=explode(',',$akses_menu);

            $query = "SELECT * FROM m_menu WHERE parent='$parent' AND is_active='1' AND menu_id IN($akses_menu) ORDER BY urutan ASC";
            return $this->db->query($query)->result_array();
        }
    }

}