<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\OtpModel;
use PHPMailer\PHPMailer\PHPMailer;

class RegisterController extends BaseController
{
    public const EMAIL_TAKEN_MESSAGE = 'Email ini sudah terdaftar. Jika sebelumnya Anda masuk dengan akun Google, '
        . 'silakan login lewat tombol Google di halaman login. Jika tidak, login dengan email dan password Anda '
        . 'atau gunakan email lain.';

    public function register()
    {
        helper(['form']);
        $session = session();

        // If a registration is already in progress, continue with verification
        $registrationData = $session->getTempdata('registration_data');
        if ($registrationData) {
            return redirect()->to('verify-otp')
                ->with('info', 'Silakan selesaikan verifikasi email Anda untuk melanjutkan pendaftaran.');
        }

        // Handle form submission
        if ($this->request->is('post')) {
            $model = model(UserModel::class);

            // Check the address before the other rules: someone whose e-mail is
            // already taken (often by an earlier Google sign-in) should learn that
            // first, not after being asked to fix the password.
            $email = (string) $this->request->getPost('email');
            if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false
                && $model->where('email', $email)->first()) {
                return redirect()->back()
                    ->withInput()
                    ->with('errorr', self::EMAIL_TAKEN_MESSAGE);
            }

            // Validate the form
            $rules = [
                'nama_lengkap' => 'required',
                'email' => 'required|valid_email',
                'password' => 'required|min_length[8]|regex_match[/^(?=.*[A-Z])(?=.*\d)(?=.*[@\.\,\!\#\$\%\^\&\*\(\)\-\_\+\=\?\:\;\<\>\{\}\[\]])/]',
                'confirm_password' => 'required|matches[password]'
            ];

            $errors = [
                'nama_lengkap' => [
                    'required' => 'Nama lengkap harus diisi'
                ],
                'email' => [
                    'required' => 'Email harus diisi',
                    'valid_email' => 'Format email tidak valid'
                ],
                'password' => [
                    'required' => 'Password harus diisi',
                    'min_length' => 'Password minimal 8 karakter',
                    'regex_match' => 'Password harus memiliki minimal 8 karakter dengan huruf kapital, angka, dan karakter khusus'
                ],
                'confirm_password' => [
                    'required' => 'Konfirmasi password harus diisi',
                    'matches' => 'Konfirmasi password tidak cocok dengan password'
                ]
            ];

            if (!$this->validate($rules, $errors)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', $this->validator->getErrors());
            }

            $data = [
                'nama_lengkap' => $this->request->getPost('nama_lengkap'),
                'email' => $this->request->getPost('email'),
                'password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT)
            ];

            // Generate and send the OTP
            $otp = $this->generateOTP();
            if ($this->sendOTPByEmail($data['email'], $otp)) {
                // Keep the registration data in the session for 5 minutes
                $session->setTempdata('registration_data', $data, 300);
                $session->set('registration_email', $data['email']);
                
                return redirect()->to('verify-otp')
                    ->with('success', 'Kami telah mengirim kode verifikasi ke email Anda. Silakan periksa kotak masuk atau folder spam.');
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Maaf, terjadi kesalahan saat mengirim kode verifikasi. Silakan coba lagi.');
        }

        return view('diagnosis/auth/register');
    }

    public function resendOTP()
    {
        $session = session();
        $registrationData = $session->getTempdata('registration_data');

        if (!$registrationData) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Sesi registrasi telah berakhir'
            ]);
        }

        // Generate a new OTP
        $newOtp = $this->generateOTP();

        // Delete the previous OTP from the database
        $model = new OTPModel();
        $model->where('email', $registrationData['email'])->delete();

        // Send the new OTP
        if ($this->sendOTPByEmail($registrationData['email'], $newOtp)) {
            // Reset session timeout
            $session->setTempdata('registration_data', $registrationData, 300);
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'OTP baru telah dikirim'
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Gagal mengirim OTP'
        ]);
    }

    public function verifyOTP()
    {
        helper(['form']);
        $session = session();
        
        // Read the pending registration from the session
        $registrationData = $session->getTempdata('registration_data');
        $registrationEmail = $session->get('registration_email');

        // No pending registration: back to the registration page
        if (!$registrationData || !$registrationEmail) {
            $session->remove('registration_email');
            $session->remove('otp_attempts');
            return redirect()->to('register')
                ->with('errorr', 'Sesi pendaftaran telah berakhir. Silakan daftar ulang.');
        }

        // Email mismatch: cancel the registration
        if ($registrationData['email'] !== $registrationEmail) {
            $session->removeTempdata('registration_data');
            $session->remove('registration_email');
            $session->remove('otp_attempts');
            return redirect()->to('register')
                ->with('errorr', 'Terjadi ketidaksesuaian data. Untuk keamanan, silakan daftar ulang.');
        }

        // Handle form submission
        if ($this->request->is('post')) {
            $otp = $this->request->getPost('otp');

            if ($this->verifyOTPFromDB($otp, $registrationEmail)) {
                $model = new UserModel();
                
                try {
                    if ($model->insert($registrationData)) {
                        // Clear the registration session data after success
                        $this->deleteOTPFromDB($otp);
                        $session->removeTempdata('registration_data');
                        $session->remove('registration_email');
                        $session->remove('otp_attempts');
                        
                        return redirect()->to('login-user')
                            ->with('success', 'Selamat! Akun Anda berhasil dibuat. Silakan login untuk mengakses layanan MentalCare.');
                    }
                } catch (\Exception $e) {
                    log_message('error', 'Failed to save the new user: ' . $e->getMessage());
                    return redirect()->back()
                        ->with('error', 'Maaf, terjadi kesalahan saat membuat akun. Silakan coba lagi.');
                }
            }

            // Count the OTP attempt
            $attempts = $session->get('otp_attempts', 0) + 1;
            $session->set('otp_attempts', $attempts);

            if ($attempts >= 3) {
                // Too many attempts: clear the registration session data
                $session->removeTempdata('registration_data');
                $session->remove('registration_email');
                $session->remove('otp_attempts');
                return redirect()->to('register')
                    ->with('errorr', 'Untuk keamanan, sesi verifikasi telah berakhir karena terlalu banyak percobaan. Silakan daftar ulang.');
            }

            return redirect()->back()
                ->with('error', 'Kode verifikasi tidak valid. Sisa ' . (3 - $attempts) . ' kali kesempatan.');
        }

        return view('diagnosis/auth/verifikasi');
    }

    protected function sendOTPByEmail($toEmail, $otp)
    {
        $model = new OTPModel();

        try {
            // Delete any previous OTP
            $model->where('email', $toEmail)->delete();

            // Store the new OTP
            $model->insert([
                'email' => $toEmail,
                'otp' => $otp,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            $email = \Config\Services::email();
            $email->setFrom(config('Email')->fromEmail, config('Email')->fromName);
            $email->setTo($toEmail);
            $email->setSubject('Kode OTP Registrasi MentalCare');

            // Embed the logo as base64
            $logoPath = FCPATH . 'img/logo.png';
            $logoData = base64_encode(file_get_contents($logoPath));

            $emailMessage = '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f7f7f7;">
                <div style="text-align: center; margin-bottom: 20px;">
                    <img src="data:image/png;base64,' . $logoData . '" alt="MentalCare Logo" style="width: 100px; height: 100px;">
                </div>
                <div style="background-color: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <h2 style="color: #0a2342; text-align: center; margin-bottom: 20px;">Verifikasi Email MentalCare</h2>
                    <p style="color: #666; line-height: 1.6;">Terima kasih telah mendaftar di MentalCare. Berikut adalah kode OTP Anda:</p>
                    <div style="text-align: center; margin: 30px 0;">
                        <div style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; display: inline-block;">
                            <h1 style="color: #D56062; font-size: 32px; letter-spacing: 5px; margin: 0;">' . $otp . '</h1>
                        </div>
                    </div>
                    <p style="color: #666; line-height: 1.6;">Kode OTP ini akan kadaluarsa dalam <strong>5 menit</strong>.</p>
                    <p style="color: #666; line-height: 1.6;">Jika Anda tidak merasa mendaftar di MentalCare, abaikan email ini.</p>
                    <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                    <p style="color: #666; text-align: center; font-size: 14px;">Salam hangat,<br>Tim MentalCare</p>
                </div>
                <div style="text-align: center; margin-top: 20px; color: #999; font-size: 12px;">
                    <p>Email ini dikirim secara otomatis, mohon tidak membalas email ini.</p>
                </div>
            </div>';

            $email->setMessage($emailMessage);
            $email->setMailType('html');

            if ($email->send()) {
                log_message('info', 'OTP sent to: ' . $toEmail);
                return true;
            } else {
                log_message('error', 'Failed to send OTP: ' . $email->printDebugger(['headers']));
                return false;
            }
        } catch (\Exception $e) {
            log_message('error', 'Error while sending OTP: ' . $e->getMessage());
            return false;
        }
    }

    protected function generateOTP()
    {
        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $otp = '';
        
        for ($i = 0; $i < 6; $i++) {
            $otp .= $characters[random_int(0, strlen($characters) - 1)];
        }
        
        return $otp;
    }

    protected function verifyOTPFromDB($otp, $email)
    {
        try {
            $model = new OTPModel(); 
            $otpData = $model->where([
                'otp' => $otp,
                'email' => $email
            ])->first();

            if ($otpData) {
                $createdAt = strtotime($otpData['created_at']);
                $currentTime = time();
                
                // The OTP must be less than 5 minutes old
                if ($currentTime - $createdAt <= 300) {
                    return true;
                }
                
                // Expired OTP: delete it
                $this->deleteOTPFromDB($otp);
            }
            
            return false;
        } catch (\Exception $e) {
            log_message('error', 'Error while verifying OTP: ' . $e->getMessage());
            return false;
        }
    }

    protected function deleteOTPFromDB($otp)
    {
        try {
            $model = new OTPModel();
            return $model->where('otp', $otp)->delete();
        } catch (\Exception $e) {
            log_message('error', 'Error while deleting OTP: ' . $e->getMessage());
            return false;
        }
    }
}
