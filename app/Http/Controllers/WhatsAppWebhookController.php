<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Transaction;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Services\ExpenseParserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client as TwilioClient;

class WhatsAppWebhookController extends Controller
{
    protected $expenseParser;

    public function __construct(ExpenseParserService $expenseParser)
    {
        $this->expenseParser = $expenseParser;
    }

    /**
     * Handle incoming WhatsApp messages
     */
    public function webhook(Request $request)
    {
        try {
            Log::info('WhatsApp webhook received', $request->all());

            // Get message details from Twilio webhook
            $from = $request->input('From'); // WhatsApp number (format: whatsapp:+521234567890)
            $body = $request->input('Body'); // Message content
            $profileName = $request->input('ProfileName'); // Sender name
            $numMedia = (int) $request->input('NumMedia', 0);

            // Check if message contains audio - delegate to audio controller
            if ($numMedia > 0) {
                $mediaContentType = $request->input('MediaContentType0');
                if (str_contains($mediaContentType, 'audio')) {
                    Log::info('Audio detected, delegating to audio controller');
                    $audioController = new \App\Http\Controllers\WhatsAppAudioController();
                    return $audioController->webhook($request);
                }
            }

            // Check if it's a help command - delegate to audio controller
            if (preg_match('/^(ayuda|help|audio|transcri)/i', trim($body))) {
                Log::info('Help/Audio command detected, delegating to audio controller');
                $audioController = new \App\Http\Controllers\WhatsAppAudioController();
                return $audioController->webhook($request);
            }

            // Extract phone number without whatsapp: prefix
            $phoneNumber = str_replace('whatsapp:', '', $from);

            // Find user by phone number (you'll need to add phone field to users table)
            // For now, we'll use the first user or create a default user
            $user = $this->findOrCreateUserByPhone($phoneNumber, $profileName);

            if (!$user) {
                $this->sendWhatsAppMessage(
                    $from,
                    "❌ *Usuario no registrado*\n\n" .
                    "Tu número de teléfono no está registrado en el sistema.\n\n" .
                    "Por favor:\n" .
                    "1. Inicia sesión en la aplicación\n" .
                    "2. Ve a tu perfil\n" .
                    "3. Agrega tu número de WhatsApp: {$phoneNumber}\n\n" .
                    "Después podrás registrar gastos e ingresos por WhatsApp."
                );
                return response('User not found', 200);
            }

            // Check if user is responding to account selection first
            $pendingIncome = Cache::get("whatsapp_pending_income_{$user->id}");

            if ($pendingIncome && is_numeric(trim($body))) {
                // User is selecting an account
                $selectedAccountNumber = (int) trim($body);
                $accounts = Account::where('user_id', $user->id)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get();

                if ($selectedAccountNumber < 1 || $selectedAccountNumber > $accounts->count()) {
                    $this->sendWhatsAppMessage(
                        $from,
                        "❌ *Número inválido*. Por favor selecciona un número entre 1 y {$accounts->count()}."
                    );
                    return response('Invalid account selection', 200);
                }

                $account = $accounts[$selectedAccountNumber - 1];
                $transactionData = $pendingIncome;

                // Clear cache
                Cache::forget("whatsapp_pending_income_{$user->id}");

                // Find or create category
                $category = Category::where('type', 'income')
                    ->where(function($query) use ($user) {
                        $query->where('user_id', $user->id)
                              ->orWhereNull('user_id');
                    })
                    ->first();

                $transaction = Transaction::create([
                    'user_id' => $user->id,
                    'account_id' => $account->id,
                    'category_id' => $category?->id,
                    'description' => $transactionData['description'],
                    'amount' => $transactionData['amount'],
                    'currency' => 'MXN',
                    'date' => $transactionData['date'],
                    'type' => 'income',
                    'notes' => $transactionData['notes'] ?? "Registrado vía WhatsApp",
                ]);

                // Update account balance
                $account->current_balance += $transactionData['amount'];
                $account->save();

                // Income category labels
                $incomeCategoryLabels = [
                    'salary' => 'Salario',
                    'sales' => 'Ventas',
                    'investment' => 'Inversión',
                    'refund' => 'Reembolso',
                    'gift' => 'Regalo',
                    'freelance' => 'Freelance',
                    'other' => 'Otros',
                ];

                $confirmationMessage = "✅ *Ingreso registrado exitosamente*\n\n" .
                    "📝 *Descripción:* {$transaction->description}\n" .
                    "💰 *Monto:* \${$transaction->amount}\n" .
                    "📂 *Categoría:* {$incomeCategoryLabels[$transactionData['category']]}\n" .
                    "🏦 *Cuenta:* {$account->name}\n" .
                    "📅 *Fecha:* {$transaction->date}\n" .
                    "🆔 *ID:* #{$transaction->id}";

                $this->sendWhatsAppMessage($from, $confirmationMessage);
                return response('Success', 200);
            }

            // Parse the message using ChatGPT
            Log::info('🤖 Iniciando análisis con ChatGPT', [
                'user' => $user->email,
                'message' => $body
            ]);

            try {
                $transactionData = $this->expenseParser->parseTransactionMessage($body);
            } catch (\Exception $e) {
                if ($e->getMessage() === 'RATE_LIMIT_EXCEEDED') {
                    $this->sendWhatsAppMessage(
                        $from,
                        "⚠️ *Límite de OpenAI alcanzado*\n\n" .
                        "Tu cuenta de OpenAI ha alcanzado el límite de requests.\n\n" .
                        "Soluciones:\n" .
                        "1. Espera 1-2 minutos antes de intentar de nuevo\n" .
                        "2. Verifica tus créditos en: https://platform.openai.com/settings/organization/billing\n" .
                        "3. Actualiza tu plan en OpenAI para aumentar los límites"
                    );
                    return response('Rate limit', 200);
                }

                if ($e->getMessage() === 'API_KEY_INVALID') {
                    $this->sendWhatsAppMessage(
                        $from,
                        "❌ *Error de configuración*\n\n" .
                        "La API key de OpenAI no es válida. Por favor contacta al administrador."
                    );
                    return response('API key invalid', 200);
                }

                throw $e;
            }

            if (!$transactionData) {
                Log::warning('⚠️ ChatGPT no pudo parsear el mensaje', [
                    'message' => $body,
                    'user' => $user->email
                ]);
                $this->sendWhatsAppMessage(
                    $from,
                    "❌ No pude entender tu mensaje. Por favor intenta de nuevo con este formato:\n\n" .
                    "*Para gastos:* \"Gasté 150 pesos en gasolina\" o \"Compré café por \$45\"\n" .
                    "*Para ingresos:* \"Ingreso de 5000 por venta\" o \"Cobré 3000 del cliente\""
                );
                return response('Could not parse message', 200);
            }

            // Check if it's an income or expense
            if (isset($transactionData['type']) && $transactionData['type'] === 'income') {
                Log::info('💰 Ingreso detectado', [
                    'user_id' => $user->id,
                    'transaction_data' => $transactionData
                ]);

                // Get user accounts
                $accounts = Account::where('user_id', $user->id)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get();

                Log::info('🏦 Cuentas encontradas', [
                    'user_id' => $user->id,
                    'accounts_count' => $accounts->count(),
                    'accounts' => $accounts->pluck('name', 'id')->toArray()
                ]);

                if ($accounts->isEmpty()) {
                    Log::error('❌ No se encontraron cuentas activas', [
                        'user_id' => $user->id,
                        'all_accounts' => Account::where('user_id', $user->id)->get()->toArray()
                    ]);
                    $this->sendWhatsAppMessage(
                        $from,
                        "❌ *Error:* No tienes cuentas activas. Por favor crea una cuenta primero."
                    );
                    return response('No active account', 200);
                }

                // If user has multiple accounts, ask which one to use
                if ($accounts->count() > 1) {
                    // Store transaction data in cache temporarily
                    Cache::put("whatsapp_pending_income_{$user->id}", $transactionData, now()->addMinutes(5));

                    // Build account selection message
                    $accountsList = "💰 *Ingreso detectado: \${$transactionData['amount']}*\n\n";
                    $accountsList .= "📋 Tienes múltiples cuentas. ¿A cuál cuenta quieres registrar este ingreso?\n\n";

                    foreach ($accounts as $index => $acc) {
                        $accountTypes = [
                            'cash' => '💵',
                            'debit' => '💳',
                            'credit' => '💳',
                            'savings' => '🏦',
                            'investment' => '📈',
                        ];
                        $icon = $accountTypes[$acc->type] ?? '🏦';
                        $balance = number_format($acc->current_balance, 2);
                        $accountsList .= ($index + 1) . ". {$icon} *{$acc->name}* (\${$balance})\n";
                    }

                    $accountsList .= "\n💬 Responde con el número de la cuenta (1, 2, etc.)";

                    $this->sendWhatsAppMessage($from, $accountsList);
                    return response('Account selection pending', 200);
                }

                // Only one account, use it
                $account = $accounts->first();

                // Find or create category
                $category = Category::where('type', 'income')
                    ->where(function($query) use ($user, $transactionData) {
                        $query->where('user_id', $user->id)
                              ->orWhereNull('user_id');
                    })
                    ->first();

                $transaction = Transaction::create([
                    'user_id' => $user->id,
                    'account_id' => $account->id,
                    'category_id' => $category?->id,
                    'description' => $transactionData['description'],
                    'amount' => $transactionData['amount'],
                    'currency' => 'MXN',
                    'date' => $transactionData['date'],
                    'type' => 'income',
                    'notes' => $transactionData['notes'] ?? "Registrado vía WhatsApp: {$body}",
                ]);

                // Update account balance
                $account->current_balance += $transactionData['amount'];
                $account->save();

                // Income category labels
                $incomeCategoryLabels = [
                    'salary' => 'Salario',
                    'sales' => 'Ventas',
                    'investment' => 'Inversión',
                    'refund' => 'Reembolso',
                    'gift' => 'Regalo',
                    'freelance' => 'Freelance',
                    'other' => 'Otros',
                ];

                $confirmationMessage = "✅ *Ingreso registrado exitosamente*\n\n" .
                    "📝 *Descripción:* {$transaction->description}\n" .
                    "💰 *Monto:* \${$transaction->amount}\n" .
                    "📂 *Categoría:* {$incomeCategoryLabels[$transactionData['category']]}\n" .
                    "🏦 *Cuenta:* {$account->name}\n" .
                    "📅 *Fecha:* {$transaction->date}\n" .
                    "🆔 *ID:* #{$transaction->id}";

                $this->sendWhatsAppMessage($from, $confirmationMessage);

            } else {
                // Create expense
                $expense = Expense::create([
                    'user_id' => $user->id,
                    'description' => $transactionData['description'],
                    'category' => $transactionData['category'],
                    'amount' => $transactionData['amount'],
                    'expense_date' => $transactionData['expense_date'],
                    'payment_method' => $transactionData['payment_method'],
                    'notes' => $transactionData['notes'] ?? "Registrado vía WhatsApp: {$body}",
                    'status' => $transactionData['status'],
                ]);

                // Expense category labels
                $expenseCategoryLabels = [
                    'food' => 'Alimentos',
                    'transport' => 'Transporte',
                    'utilities' => 'Servicios',
                    'supplies' => 'Suministros',
                    'maintenance' => 'Mantenimiento',
                    'marketing' => 'Marketing',
                    'salaries' => 'Salarios',
                    'other' => 'Otros',
                ];

                $confirmationMessage = "✅ *Gasto registrado exitosamente*\n\n" .
                    "📝 *Descripción:* {$expense->description}\n" .
                    "💰 *Monto:* \${$expense->amount}\n" .
                    "📂 *Categoría:* {$expenseCategoryLabels[$expense->category]}\n" .
                    "📅 *Fecha:* {$expense->expense_date}\n" .
                    "🆔 *ID:* #{$expense->id}";

                $this->sendWhatsAppMessage($from, $confirmationMessage);
            }

            return response('Success', 200);

        } catch (\Exception $e) {
            Log::error('WhatsApp webhook error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            if (isset($from)) {
                $this->sendWhatsAppMessage($from, '❌ Ocurrió un error al procesar tu mensaje. Por favor intenta de nuevo.');
            }

            return response('Error', 500);
        }
    }

    /**
     * Send WhatsApp message using Twilio
     */
    protected function sendWhatsAppMessage(string $to, string $message)
    {
        try {
            $twilio = new TwilioClient(
                config('services.twilio.sid'),
                config('services.twilio.token')
            );

            $twilio->messages->create(
                $to,
                [
                    'from' => config('services.twilio.whatsapp_number'),
                    'body' => $message,
                ]
            );

            Log::info('WhatsApp message sent', ['to' => $to, 'message' => $message]);

        } catch (\Exception $e) {
            Log::error('Failed to send WhatsApp message', [
                'to' => $to,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Find user by phone number
     */
    protected function findOrCreateUserByPhone(string $phoneNumber, string $profileName): ?User
    {
        // Clean phone number (remove whatsapp: prefix if present)
        $cleanPhone = str_replace('whatsapp:', '', $phoneNumber);

        // Try to find user by phone number
        $user = User::where('phone', $cleanPhone)->first();

        if (!$user) {
            Log::warning('❌ Usuario no encontrado por teléfono', [
                'phone' => $cleanPhone,
                'profile_name' => $profileName
            ]);
        }

        return $user;
    }

    /**
     * Webhook verification for Twilio
     */
    public function verify(Request $request)
    {
        return response('Webhook verified', 200);
    }
}
