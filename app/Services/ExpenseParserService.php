<?php

namespace App\Services;

use OpenAI\Laravel\Facades\OpenAI;

class ExpenseParserService
{
    /**
     * Parse transaction message using ChatGPT (supports both expenses and income)
     *
     * @param string $message
     * @return array|null
     */
    public function parseTransactionMessage(string $message): ?array
    {
        // Check if message contains income keywords
        $isIncome = $this->detectIncome($message);

        if ($isIncome) {
            return $this->parseIncomeMessage($message);
        }

        return $this->parseExpenseMessage($message);
    }

    /**
     * Detect if message is about income based on keywords
     *
     * @param string $message
     * @return bool
     */
    private function detectIncome(string $message): bool
    {
        $message = strtolower($message);

        $incomeKeywords = [
            'ingreso',
            'ingresos',
            'cobré',
            'cobre',
            'cobro',
            'pago recibido',
            'recibí',
            'recibi',
            'me pagaron',
            'pagaron',
            'ganancia',
            'venta',
            'vendí',
            'vendi',
            'income',
            'entrada',
            'entró',
            'entro',
            'deposito',
            'depósito',
            'depositaron',
        ];

        foreach ($incomeKeywords as $keyword) {
            if (str_contains($message, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parse income message using ChatGPT
     *
     * @param string $message
     * @return array|null
     */
    public function parseIncomeMessage(string $message): ?array
    {
        try {
            \Log::info('📤 Enviando mensaje de INGRESO a ChatGPT', [
                'message' => $message,
                'model' => 'gpt-4o-mini'
            ]);

            $result = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Eres un asistente experto que analiza mensajes de INGRESOS en español.
                        Debes extraer información estructurada y responder ÚNICAMENTE con un JSON válido.

                        Formato del JSON:
                        {
                            "description": "descripción breve del ingreso",
                            "amount": número sin símbolos,
                            "category": "salary|sales|investment|refund|gift|freelance|other",
                            "notes": "información adicional" o null
                        }

                        Reglas de categorización para INGRESOS:
                        - salary: sueldo, salario, nómina, pago mensual, quincena
                        - sales: venta, vendí, cobré venta, cliente pagó
                        - investment: inversión, rendimiento, dividendo, interés
                        - refund: devolución, reembolso, reintegro
                        - gift: regalo, donación, obsequio
                        - freelance: trabajo freelance, proyecto, honorarios, consultoría
                        - other: todo lo demás

                        IMPORTANTE: Responde SOLO el JSON, sin texto adicional, sin markdown, sin explicaciones.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $message
                    ]
                ],
                'temperature' => 0.2,
                'max_tokens' => 150,
                'response_format' => ['type' => 'json_object'],
            ]);

            $content = $result->choices[0]->message->content;

            \Log::info('📥 Respuesta de ChatGPT para INGRESO recibida', [
                'raw_response' => $content,
                'tokens_used' => $result->usage->totalTokens ?? 'N/A'
            ]);

            // Clean up the response
            $content = trim($content);
            $content = preg_replace('/^```json\s*/i', '', $content);
            $content = preg_replace('/\s*```$/i', '', $content);

            $parsed = json_decode($content, true);

            \Log::info('🔍 Parseando JSON de INGRESO', [
                'cleaned_content' => $content,
                'parsed_result' => $parsed,
                'json_error' => json_last_error_msg()
            ]);

            if (!$parsed || !isset($parsed['description']) || !isset($parsed['amount'])) {
                \Log::error('Failed to parse income message', [
                    'message' => $message,
                    'response' => $content
                ]);
                return null;
            }

            // Ensure category is valid
            $validCategories = ['salary', 'sales', 'investment', 'refund', 'gift', 'freelance', 'other'];
            if (!isset($parsed['category']) || !in_array($parsed['category'], $validCategories)) {
                $parsed['category'] = 'other';
            }

            // Add default values for income
            $parsed['date'] = now()->format('Y-m-d');
            $parsed['type'] = 'income';

            \Log::info('✅ Ingreso parseado completo', [
                'final_data' => $parsed
            ]);

            return $parsed;

        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();

            \Log::error('Error parsing income message', [
                'message' => $message,
                'error' => $errorMessage,
                'error_type' => get_class($e)
            ]);

            // Check if it's a rate limit error
            if (str_contains($errorMessage, 'rate limit') || str_contains($errorMessage, 'Rate limit')) {
                throw new \Exception('RATE_LIMIT_EXCEEDED');
            }

            // Check if it's an authentication error
            if (str_contains($errorMessage, 'API key') || str_contains($errorMessage, 'authentication')) {
                throw new \Exception('API_KEY_INVALID');
            }

            return null;
        }
    }

    /**
     * Parse expense message using ChatGPT
     *
     * @param string $message
     * @return array|null
     */
    public function parseExpenseMessage(string $message): ?array
    {
        try {
            \Log::info('📤 Enviando mensaje a ChatGPT', [
                'message' => $message,
                'model' => 'gpt-4o-mini'
            ]);

            $result = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Eres un asistente experto que analiza mensajes de gastos en español.
                        Debes extraer información estructurada y responder ÚNICAMENTE con un JSON válido.

                        Formato del JSON:
                        {
                            "description": "descripción breve del gasto",
                            "amount": número sin símbolos,
                            "category": "food|transport|utilities|supplies|maintenance|marketing|salaries|other",
                            "payment_method": "cash|debit_card|credit_card|transfer|check" o null,
                            "notes": "información adicional" o null
                        }

                        Reglas de categorización:
                        - food: café, comida, restaurante, desayuno, almuerzo, cena, oxxo, super, mercado, despensa
                        - transport: gasolina, uber, taxi, transporte, combustible, pasaje, metro
                        - utilities: luz, agua, internet, teléfono, gas, servicio, cfe, telmex
                        - supplies: papelería, material, insumos, suministros
                        - maintenance: reparación, mantenimiento, arreglo
                        - marketing: publicidad, anuncios, promoción
                        - salaries: nómina, sueldo, salario, pago empleado
                        - other: todo lo demás

                        IMPORTANTE: Responde SOLO el JSON, sin texto adicional, sin markdown, sin explicaciones.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $message
                    ]
                ],
                'temperature' => 0.2,
                'max_tokens' => 150,
                'response_format' => ['type' => 'json_object'],
            ]);

            $content = $result->choices[0]->message->content;

            \Log::info('📥 Respuesta de ChatGPT recibida', [
                'raw_response' => $content,
                'tokens_used' => $result->usage->totalTokens ?? 'N/A'
            ]);

            // Clean up the response (remove markdown code blocks if present)
            $content = trim($content);
            $content = preg_replace('/^```json\s*/i', '', $content);
            $content = preg_replace('/\s*```$/i', '', $content);

            $parsed = json_decode($content, true);

            \Log::info('🔍 Parseando JSON', [
                'cleaned_content' => $content,
                'parsed_result' => $parsed,
                'json_error' => json_last_error_msg()
            ]);

            if (!$parsed || !isset($parsed['description']) || !isset($parsed['amount'])) {
                \Log::error('Failed to parse expense message', [
                    'message' => $message,
                    'response' => $content
                ]);
                return null;
            }

            // Ensure category is valid
            $validCategories = ['food', 'transport', 'utilities', 'supplies', 'maintenance', 'marketing', 'salaries', 'other'];
            if (!isset($parsed['category']) || !in_array($parsed['category'], $validCategories)) {
                $parsed['category'] = 'other';
            }

            // Ensure payment_method is valid
            $validPaymentMethods = ['cash', 'debit_card', 'credit_card', 'transfer', 'check'];
            if (isset($parsed['payment_method']) && !in_array($parsed['payment_method'], $validPaymentMethods)) {
                $parsed['payment_method'] = null;
            }

            // Add default values
            $parsed['expense_date'] = now()->format('Y-m-d');
            $parsed['status'] = 'pending';

            return $parsed;

        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();

            \Log::error('Error parsing expense message', [
                'message' => $message,
                'error' => $errorMessage,
                'error_type' => get_class($e)
            ]);

            // Check if it's a rate limit error
            if (str_contains($errorMessage, 'rate limit') || str_contains($errorMessage, 'Rate limit')) {
                throw new \Exception('RATE_LIMIT_EXCEEDED');
            }

            // Check if it's an authentication error
            if (str_contains($errorMessage, 'API key') || str_contains($errorMessage, 'authentication')) {
                throw new \Exception('API_KEY_INVALID');
            }

            return null;
        }
    }

    /**
     * Get suggested category based on keywords
     *
     * @param string $message
     * @return string
     */
    private function getSuggestedCategory(string $message): string
    {
        $message = strtolower($message);

        $categories = [
            'food' => ['café', 'comida', 'restaurante', 'desayuno', 'almuerzo', 'cena', 'oxxo', 'super', 'mercado'],
            'transport' => ['gasolina', 'uber', 'taxi', 'transporte', 'combustible', 'pasaje'],
            'utilities' => ['luz', 'agua', 'internet', 'teléfono', 'gas', 'servicio'],
            'supplies' => ['papelería', 'material', 'insumo', 'suministro'],
            'maintenance' => ['reparación', 'mantenimiento', 'arreglo'],
            'marketing' => ['publicidad', 'anuncio', 'promoción', 'marketing'],
            'salaries' => ['nómina', 'sueldo', 'salario', 'pago empleado'],
        ];

        foreach ($categories as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($message, $keyword)) {
                    return $category;
                }
            }
        }

        return 'other';
    }
}
