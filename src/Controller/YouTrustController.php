<?php

namespace App\Controller;

use App\Dto\YouTrust\DocumentConfig;
use App\Dto\YouTrust\CustomTextConfig;
use App\Dto\YouTrust\EmailNotification;
use App\Dto\YouTrust\ReminderSettings;
use App\Dto\YouTrust\SenderConfig;
use App\Dto\YouTrust\SignatureRequestConfig;
use App\Dto\YouTrust\SignerConfig;
use App\Service\YouTrustService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for YouTrust API integration.
 *
 * This controller provides example endpoints for using the YouTrustService.
 * You can extend these endpoints or create your own based on your needs.
 */
class YouTrustController extends AbstractController
{
    public function __construct(
        private YouTrustService $youTrustService,
    ) {}

    // ========================================================================
    // EXAMPLE ENDPOINTS
    // ========================================================================

    /**
     * Example: List all signature requests
     */
    #[Route('/api/youtrust/signature-requests', name: 'youtrust_list_signature_requests', methods: ['GET'])]
    public function listSignatureRequests(): JsonResponse
    {
        try {
            $signatureRequests = $this->youTrustService->listSignatureRequests();
            return $this->json($signatureRequests);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Example: Get a specific signature request
     */
    #[Route('/api/youtrust/signature-requests/{id}', name: 'youtrust_get_signature_request', methods: ['GET'])]
    public function getSignatureRequest(string $id): JsonResponse
    {
        try {
            $signatureRequest = $this->youTrustService->getSignatureRequest($id);
            return $this->json($signatureRequest);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Example: Cancel a signature request
     */
    #[Route('/api/youtrust/signature-requests/{id}/cancel', name: 'youtrust_cancel_signature_request', methods: ['POST'])]
    public function cancelSignatureRequest(string $id): JsonResponse
    {
        try {
            $result = $this->youTrustService->cancelSignatureRequest($id);
            return $this->json($result);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Example: List documents for a signature request
     */
    #[Route('/api/youtrust/signature-requests/{id}/documents', name: 'youtrust_list_documents', methods: ['GET'])]
    public function listDocuments(string $id): JsonResponse
    {
        try {
            $documents = $this->youTrustService->listDocuments($id);
            return $this->json($documents);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Example: Delete a document
     */
    #[Route('/api/youtrust/signature-requests/{id}/documents/{docId}', name: 'youtrust_delete_document', methods: ['DELETE'])]
    public function deleteDocument(string $id, string $docId): JsonResponse
    {
        try {
            $result = $this->youTrustService->deleteDocument($id, $docId);
            return $this->json($result);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Example: List signers for a signature request
     */
    #[Route('/api/youtrust/signature-requests/{id}/signers', name: 'youtrust_list_signers', methods: ['GET'])]
    public function listSigners(string $id): JsonResponse
    {
        try {
            $signers = $this->youTrustService->listSigners($id);
            return $this->json($signers);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Example: Delete a signer
     */
    #[Route('/api/youtrust/signature-requests/{id}/signers/{signerId}', name: 'youtrust_delete_signer', methods: ['DELETE'])]
    public function deleteSigner(string $id, string $signerId): JsonResponse
    {
        try {
            $result = $this->youTrustService->deleteSigner($id, $signerId);
            return $this->json($result);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    // ========================================================================
    // TEST ENDPOINTS
    // ========================================================================

    /**
     * Get a test document for signing tests
     *
     * This endpoint provides a simple test PDF document that can be used for testing
     * the signature workflow.
     */
    #[Route('/api/youtrust/test-document', name: 'youtrust_get_test_document', methods: ['GET'])]
    public function getTestDocument(): JsonResponse
    {
        $testDocumentPath = $this->getParameter('kernel.project_dir') . '/public/uploads/test-document.pdf';
        
        if (!file_exists($testDocumentPath)) {
            return $this->json([
                'error' => 'Test document not found',
                'expected_path' => $testDocumentPath
            ], 404);
        }

        return $this->json([
            'success' => true,
            'document_path' => $testDocumentPath,
            'url' => '/uploads/test-document.pdf',
            'message' => 'Test document is available for signing tests'
        ]);
    }

    /**
     * Download the test document PDF directly
     *
     * This endpoint returns the test PDF file for direct download.
     */
    #[Route('/api/youtrust/test-document/download', name: 'youtrust_download_test_document', methods: ['GET'])]
    public function downloadTestDocument(): File
    {
        $testDocumentPath = $this->getParameter('kernel.project_dir') . '/public/uploads/test-document.pdf';
        
        return new File($testDocumentPath);
    }

    /**
     * Create a simple signature request with one test document and one signer for testing.
     *
     * This is a simplified version of createCompleteSignatureRequest that allows testing
     * with a single signer and the test document.
     */
    #[Route('/api/youtrust/signature-requests/simple', name: 'youtrust_create_simple_signature_request', methods: ['POST'])]
    public function createSimpleSignatureRequest(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            // Use default test document if not provided
            $filePath = $data['file_path'] ?? $this->getParameter('kernel.project_dir') . '/public/uploads/test-document.pdf';

            // Validate that the file exists
            if (!file_exists($filePath)) {
                return $this->json([
                    'error' => 'Document file not found: ' . $filePath
                ], 400);
            }

            // Validate signer data
            if (!isset($data['signer'])) {
                return $this->json([
                    'error' => 'Signer information is required (first_name, last_name, email)'
                ], 400);
            }

            $signerData = $data['signer'];
            if (!isset($signerData['first_name']) || !isset($signerData['last_name']) || !isset($signerData['email'])) {
                return $this->json([
                    'error' => 'Signer must have first_name, last_name, and email'
                ], 400);
            }

            // Create signature request configuration with sensible defaults for testing
            $reminderSettings = new ReminderSettings(
                $data['reminder_interval_days'] ?? 1,
                $data['reminder_max_occurrences'] ?? 3
            );

            $customText = new CustomTextConfig(
                $data['request_subject'] ?? 'Test Signature Request',
                $data['request_body'] ?? 'This is a test signature request for development purposes.',
                $data['reminder_subject'] ?? 'Reminder: Signature Request',
                $data['reminder_body'] ?? 'Please remember to sign the test document.'
            );

            $sender = new SenderConfig(
                $data['sender_type'] ?? 'custom',
                $data['sender_custom_name'] ?? 'Test System'
            );

            $emailNotification = new EmailNotification($sender, $customText);

            $signatureRequestConfig = new SignatureRequestConfig(
                $data['name'] ?? 'Test Signature Request',
                $data['delivery_mode'] ?? 'email',
                $data['ordered_signers'] ?? false,
                $data['smart_anchors_resolution'] ?? 'on_activation',
                $data['timezone'] ?? 'Europe/Paris',
                $data['external_id'] ?? null,
                $data['audit_trail_locale'] ?? 'fr',
                $data['signers_allowed_to_decline'] ?? true,
                $reminderSettings,
                $emailNotification
            );

            // Create document configuration
            $documentConfig = new DocumentConfig(
                $filePath,
                $data['document_nature'] ?? 'signable_document',
                $data['parse_anchors'] ?? true
            );

            // Create signer configuration
            $signerConfig = new SignerConfig(
                $signerData['first_name'],
                $signerData['last_name'],
                $signerData['email'],
                $signerData['phone_number'] ?? null,
                $signerData['locale'] ?? 'fr',
                $signerData['signature_level'] ?? 'electronic_signature',
                $signerData['delivery_mode'] ?? 'email',
                $signerData['signature_authentication_mode'] ?? 'otp_sms'
            );

            // Execute the simple workflow (single document, single signer)
            $result = $this->youTrustService->createSimpleSignatureRequest(
                $signatureRequestConfig,
                $documentConfig,
                $signerConfig
            );

            return $this->json([
                'success' => true,
                'message' => 'Simple signature request created and activated successfully',
                'data' => $result,
            ]);

        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    // ========================================================================
    // MAIN WORKFLOW ENDPOINT
    // ========================================================================

    /**
     * Create and activate a complete signature request with document and 3 signers.
     *
     * This endpoint demonstrates the complete workflow:
     * 1. Create signature request
     * 2. Upload document
     * 3. Add 3 signers
     * 4. Activate the request
     */
    #[Route('/api/youtrust/signature-requests/complete', name: 'youtrust_create_complete_signature_request', methods: ['POST'])]
    public function createCompleteSignatureRequest(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            // Validate required data
            if (!isset($data['file_path']) || !isset($data['signers']) || count($data['signers']) !== 3) {
                return $this->json([
                    'error' => 'file_path and exactly 3 signers are required'
                ], 400);
            }

            // Create signature request configuration
            $reminderSettings = new ReminderSettings(
                $data['reminder_interval_days'] ?? 1,
                $data['reminder_max_occurrences'] ?? 5
            );

            $customText = new CustomTextConfig(
                $data['request_subject'] ?? null,
                $data['request_body'] ?? null,
                $data['reminder_subject'] ?? null,
                $data['reminder_body'] ?? null
            );

            $sender = new SenderConfig(
                $data['sender_type'] ?? 'custom',
                $data['sender_custom_name'] ?? null
            );

            $emailNotification = new EmailNotification($sender, $customText);

            $signatureRequestConfig = new SignatureRequestConfig(
                $data['name'] ?? 'Convention de stage',
                $data['delivery_mode'] ?? 'email',
                $data['ordered_signers'] ?? true,
                $data['smart_anchors_resolution'] ?? 'on_activation',
                $data['timezone'] ?? 'Europe/Paris',
                $data['external_id'] ?? null,
                $data['audit_trail_locale'] ?? 'fr',
                $data['signers_allowed_to_decline'] ?? false,
                $reminderSettings,
                $emailNotification
            );

            // Create document configuration
            $documentConfig = new DocumentConfig(
                $data['file_path'],
                $data['document_nature'] ?? 'signable_document',
                $data['parse_anchors'] ?? true
            );

            // Create 3 signer configurations
            $signerConfigs = [];
            foreach ($data['signers'] as $signerData) {
                $signerConfig = new SignerConfig(
                    $signerData['first_name'],
                    $signerData['last_name'],
                    $signerData['email'],
                    $signerData['phone_number'] ?? null,
                    $signerData['locale'] ?? 'fr',
                    $signerData['signature_level'] ?? 'electronic_signature',
                    $signerData['delivery_mode'] ?? 'email',
                    $signerData['signature_authentication_mode'] ?? 'otp_sms'
                );
                $signerConfigs[] = $signerConfig;
            }

            // Execute the complete workflow
            $result = $this->youTrustService->createCompleteSignatureRequest(
                $signatureRequestConfig,
                $documentConfig,
                $signerConfigs
            );

            return $this->json([
                'success' => true,
                'message' => 'Signature request created and activated successfully',
                'data' => $result,
            ]);

        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    // ========================================================================
    // HEALTH CHECK
    // ========================================================================

    /**
     * Check YouTrust service configuration
     */
    #[Route('/api/youtrust/health', name: 'youtrust_health_check', methods: ['GET'])]
    public function healthCheck(): JsonResponse
    {
        $isConfigured = $this->youTrustService->isConfigured();

        return $this->json([
            'configured' => $isConfigured,
            'api_base_url' => $this->youTrustService->getApiBaseUrl(),
            'api_key' => $this->youTrustService->getApiKeyMasked(),
        ]);
    }
}
