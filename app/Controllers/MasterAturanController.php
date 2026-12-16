<?php

namespace App\Controllers;

use App\Models\AturanModel;
use App\Models\PenyakitModel;
use App\Models\GejalaModel;

class MasterAturanController extends BaseController
{
    public function index()
    {
        $aturanModel = new AturanModel();
        $aturanData = $aturanModel->findAll();

        $penyakitModel = new PenyakitModel();
        $gejalaModel = new GejalaModel();

        foreach ($aturanData as $key => $aturan) {
            $penyakitData = $penyakitModel->find($aturan['id_penyakit']);
            $gejalaData = $gejalaModel->find($aturan['id_gejala']);

            $aturanData[$key]['penyakit'] = $penyakitData;
            $aturanData[$key]['gejala'] = $gejalaData;
        }

        $data = [
            'aturan' => $aturanData,
            'title' => 'Data Aturan',
        ];

        return view('admin/master_aturan/index', $data);
    }


    public function new()
    {
        $penyakitModel = new PenyakitModel();
        $gejalaModel = new GejalaModel();

        $data = [
            'penyakit' => $penyakitModel->orderBy('kode_penyakit', 'ASC')->findAll(),
            'gejala' => $gejalaModel->orderBy('kode_gejala', 'ASC')->findAll(),
            'title' => 'Tambah Aturan',
        ];

        return view('admin/master_aturan/new', $data);
    }


    public function simpan()
    {
        $aturanModel = new AturanModel();

        $data = [
            'id_penyakit' => $this->request->getPost('penyakit'),
            'id_gejala' => $this->request->getPost('gejala'),
            'mb' => $this->request->getPost('mb'),
            'md' => $this->request->getPost('md'),
            'cf' => $this->request->getPost('mb') - $this->request->getPost('md'),
        ];

        // Check whether this depression level + symptom combination already exists
        $existingData = $aturanModel->where('id_penyakit', $data['id_penyakit'])
        ->where('id_gejala', $data['id_gejala'])
        ->first();

        if ($existingData) {
            return redirect()->to(base_url('/admin/master_aturan/new'))
            ->withInput()
            ->with('error', 'Kombinasi data aturan dari kode_penyakit dan kode_gejala sudah ada!');
        }

        $aturanModel->insert($data);

        return redirect()->back()->with('success', 'Aturan berhasil ditambahkan.');
    }


    public function edit($id)
    {
        $aturanModel = new AturanModel();
        $penyakitModel = new PenyakitModel();
        $gejalaModel = new GejalaModel();

        $aturanData = $aturanModel->find($id);
        if (! $aturanData) {
            return redirect()->to('admin/master_aturan')->with('error', 'Data aturan tidak ditemukan.');
        }

        // Sort depression levels by code
        $penyakitData = $penyakitModel->orderBy('kode_penyakit', 'ASC')->findAll();

        // Sort symptoms by code
        $gejalaData = $gejalaModel->orderBy('kode_gejala', 'ASC')->findAll();

        $data = [
            'aturan' => $aturanData,
            'penyakit' => $penyakitData,
            'gejala' => $gejalaData,
            'title' => 'Edit Aturan',
        ];

        return view('admin/master_aturan/edit', $data);
    }


    public function update($id)
    {
        $aturanModel = new AturanModel();

        // Load the existing rule
        $existingData = $aturanModel->find($id);

        $data = [
            'id_penyakit' => $this->request->getPost('penyakit'),
            'id_gejala' => $this->request->getPost('gejala'),
            'mb' => $this->request->getPost('mb'),
            'md' => $this->request->getPost('md'),
            'cf' => $this->request->getPost('mb') - $this->request->getPost('md'),
        ];

        // Make sure the depression level + symptom combination stays unique
        $existingCombination = $aturanModel->where('id_penyakit', $data['id_penyakit'])
        ->where('id_gejala', $data['id_gejala'])
        ->where('id_aturan !=', $id)
        ->first();

        if ($existingCombination) {
            return redirect()->to(base_url('/admin/master_aturan/edit/' . $id))
            ->withInput()
            ->with('error', 'Kombinasi data aturan dari kode_penyakit dan kode_gejala sudah ada!');
        }

        // Stop if nothing changed
        if (!$existingData || !$this->isDataChanged($this->request->getPost(), $existingData)) {
            return redirect()->to('admin/master_aturan')->withInput()->with('error', 'Tidak ada perubahan data gejala.');
        }

        $aturanModel->update($id, $data);

        return redirect()->to(base_url('/admin/master_aturan'))->with('success', 'Aturan berhasil diperbarui.');
    }

    // Check whether any field changed
    private function isDataChanged($newData, $existingData)
    {
        // Compare the submitted values with the stored ones
        return $newData['penyakit'] !== $existingData['id_penyakit'] ||
        $newData['gejala'] !== $existingData['id_gejala'] ||
        $newData['mb'] !== $existingData['mb'] ||
        $newData['md'] !== $existingData['md'];
    }


    public function delete($id)
    {
        $aturanModel = new AturanModel();
        // Lakukan soft delete
        $aturanModel->delete($id);

        return redirect()->to(base_url('/admin/master_aturan'))->with('success', 'Data aturan berhasil dipindahkan ke Recycle Bin.');
    }

}