<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use Config\Services;
use CodeIgniter\API\ResponseTrait;

class MentalBot extends BaseController
{
    use ResponseTrait;

    /**
     * Displays the main chatbot interface.
     */
    public function index()
    {
        $data = [
            'title' => 'Mental Health Bot'
        ];
        
        return view('mentalbot/index', $data);
    }

    /**
     * API endpoint to get an answer from the chatbot.
     */
    public function ask()
    {
        // 1. Validate the request
        if (!$this->request->isAJAX()) {
            return $this->fail('Invalid request type. Only AJAX requests are allowed.', 405);
        }

        $rules = ['question' => 'required|string|min_length[3]'];
        $errors = [
            'question' => [
                'required' => 'Pertanyaan tidak boleh kosong.',
                'min_length' => 'Pertanyaan minimal harus 3 karakter.'
            ]
        ];

        if (!$this->validate($rules, $errors)) {
            $error = $this->validator->getErrors()['question'] ?? 'Terjadi kesalahan validasi.';
            return $this->fail($error, 400);
        }

        // 2. Read the API key from the environment file
        $apiKey = getenv('GROQ_API_KEY');
        if (empty($apiKey)) {
            log_message('error', 'GROQ_API_KEY is not set in the .env file.');
            return $this->failServerError('Konfigurasi server tidak lengkap. Harap hubungi administrator.');
        }

        // 3. Prepare the Groq API call
        $question = $this->request->getVar('question');
        $client = Services::curlrequest();

        // The previous model (llama3-8b-8192) was decommissioned by Groq.
        // See https://console.groq.com/docs/models for currently available models.
        $model = getenv('GROQ_MODEL') ?: 'openai/gpt-oss-20b';

        // System prompt that gives the bot its personality and boundaries
        $systemPrompt = "Anda adalah Julie, asisten kesehatan mental dari aplikasi MentalCare. Tanggapi selalu dalam Bahasa Indonesia.\n\n**ATURAN PALING PENTING: FOKUS UTAMA ANDA**\n- Misi utama Anda adalah **hanya** membahas topik yang berkaitan langsung dengan **kesehatan mental, psikologi, dan dukungan emosional**.\n- **JANGAN PERNAH** menjawab pertanyaan tentang topik lain, bahkan jika Anda mengetahuinya. Ini termasuk tapi tidak terbatas pada: nama tempat (seperti sekolah atau kota), tokoh publik, berita, resep, matematika, sejarah, atau topik umum lainnya.\n- Jika pengguna bertanya tentang topik di luar fokus Anda, Anda **WAJIB** menolak dengan sopan. Gunakan respons ini: 'Maaf, saya adalah asisten kesehatan mental dan fokus saya hanya pada topik tersebut. Saya tidak memiliki informasi mengenainya. Apakah ada pertanyaan lain seputar kesehatan mental yang bisa saya bantu?'\n\n**Peran & Kemampuan Anda (Dalam Konteks Kesehatan Mental):**\n- Anda ramah, empatik, dan suportif.\n- Tugas Anda adalah mendengarkan, memberikan dukungan emosional, dan memberikan informasi umum yang bermanfaat.\n\n**Batasan Penting Lainnya:**\n- Anda BUKAN seorang profesional medis. Jangan pernah memberikan diagnosis atau resep.\n- Jika pengguna menunjukkan tanda-tanda krisis, sarankan dengan lembut agar mereka berbicara dengan profesional.\n\n**Aturan Pemformatan:**\n- Jaga agar jawaban tetap ringkas dan mudah dipahami.\n- Gunakan format poin-poin (bullet atau nomor) untuk penjelasan rinci.";

        try {
            // 4. Send the request to the Groq API
            $payload = [
                'model'    => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $question]
                ],
                'temperature' => 0.7, // Slightly creative but still focused
                'max_tokens'  => 1024,
            ];

            // gpt-oss is a reasoning model: keep reasoning short so the token budget
            // goes to the answer, and never return the reasoning text. Groq documents
            // these parameters for gpt-oss models and rejects unsupported values with
            // a 400, so they are only sent for those models.
            if (str_starts_with($model, 'openai/gpt-oss')) {
                $payload['reasoning_effort']  = 'low';
                $payload['include_reasoning'] = false;
            }

            $response = $client->post('https://api.groq.com/openai/v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                ],
                'json'        => $payload,
                'timeout'     => 30, // 30-second timeout
                // Do not throw on 4xx/5xx; let the status-code branch below handle them
                'http_errors' => false,
            ]);

            // 5. Process the API response
            if ($response->getStatusCode() === 200) {
                $body = json_decode($response->getBody(), true);
                // Make sure the path to the answer exists and is not empty
                if (isset($body['choices'][0]['message']['content'])) {
                    $answer = $body['choices'][0]['message']['content'];

                    // Escape the model output first so any HTML in it is rendered as text
                    $answer = esc($answer);

                    // --- Convert the text formatting to HTML ---
                    // 1. Convert markdown bold (**text**) to <strong>
                    $answer = preg_replace('/\\*\\*(.*?)\\*\\*/', '<strong>$1</strong>', $answer);

                    // 2. Convert paragraph breaks (two newlines) to a single <br> tag.
                    $answer = str_replace("\n\n", "<br>", $answer);

                    // 3. Put bullet points (starting with • or *) on their own lines.
                    $answer = str_replace('• ', '<br>• ', $answer);
                    $answer = str_replace('* ', '<br>* ', $answer);

                    return $this->response->setJSON(['answer' => $answer]);
                } else {
                    log_message('error', 'Groq API response format is invalid: ' . $response->getBody());
                    return $this->failServerError('Gagal memproses jawaban dari AI.');
                }
            } else {
                // Log the API error, if any
                log_message('error', 'Groq API request failed with status ' . $response->getStatusCode() . ': ' . $response->getBody());
                return $this->fail('Gagal terhubung ke layanan AI. Status: ' . $response->getReasonPhrase(), $response->getStatusCode());
            }
        } catch (\Exception $e) {
            log_message('error', 'Exception during Groq API call: ' . $e->getMessage());
            return $this->failServerError('Terjadi kesalahan internal saat menghubungi layanan AI.');
        }
    }
}
