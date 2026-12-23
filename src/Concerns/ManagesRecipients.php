<?php

namespace VeezDelivery\Concerns;

/**
 * Métodos de gestión de Mis destinatarios (/api/v1/recipients) para VeezClient.
 */
trait ManagesRecipients {
    /**
     * Lista o pagina los destinatarios frecuentes de la organización autenticada.
     * Parámetros opcionales: q, source, limit, page, pageSize.
     */
    public function listRecipients(array $query = []): array {
        return $this->request('/recipients', 'GET', [], $query);
    }

    /**
     * Obtiene un destinatario frecuente por su documento fiscal (RUT, DNI, CUIT, RUC, RFC, CPF, NIT, etc.).
     */
    public function getRecipient(string $taxId): array {
        return $this->request('/recipients/' . rawurlencode($taxId), 'GET');
    }

    /**
     * Crea o actualiza un destinatario frecuente (y sus direcciones validadas).
     */
    public function upsertRecipient(array $params): array {
        return $this->request('/recipients', 'POST', $params);
    }

    /**
     * Actualiza un destinatario existente por documento fiscal.
     */
    public function updateRecipient(string $taxId, array $params): array {
        return $this->request('/recipients/' . rawurlencode($taxId), 'PUT', $params);
    }

    /**
     * Elimina un destinatario frecuente de la organización.
     */
    public function deleteRecipient(string $taxId): array {
        return $this->request('/recipients/' . rawurlencode($taxId), 'DELETE');
    }

    /**
     * Elimina una dirección específica de un destinatario frecuente.
     */
    public function deleteRecipientAddress(string $taxId, string $addressId): array {
        return $this->request(
            '/recipients/' . rawurlencode($taxId) . '/addresses/' . rawurlencode($addressId),
            'DELETE'
        );
    }

    /**
     * Marca una dirección como predeterminada para el destinatario.
     */
    public function setDefaultRecipientAddress(string $taxId, string $addressId): array {
        return $this->request(
            '/recipients/' . rawurlencode($taxId) . '/addresses/' . rawurlencode($addressId) . '/default',
            'PATCH'
        );
    }

    /**
     * Elimina masivamente hasta 500 destinatarios por sus identificadores fiscales.
     */
    public function bulkDeleteRecipients(array $taxIds): array {
        return $this->request('/recipients/bulk-delete', 'POST', ['tax_ids' => array_values($taxIds)]);
    }

    /**
     * Importa de forma síncrona un lote de hasta 300 destinatarios.
     */
    public function importRecipients(array $items): array {
        return $this->request('/recipients/import', 'POST', ['items' => array_values($items)]);
    }

    /**
     * Inicia un trabajo asíncrono de importación masiva de destinatarios (hasta 10.000 registros).
     */
    public function startRecipientImportJob(array $params): array {
        return $this->request('/recipients/import-jobs', 'POST', $params);
    }

    /**
     * Adjunta un bloque (chunk) de destinatarios a un trabajo de importación en curso.
     */
    public function appendRecipientImportChunk(string $jobId, array $params): array {
        return $this->request('/recipients/import-jobs/' . rawurlencode($jobId) . '/chunks', 'POST', $params);
    }

    /**
     * Consulta el progreso en tiempo real de un trabajo de importación de destinatarios.
     */
    public function getRecipientImportJob(string $jobId): array {
        return $this->request('/recipients/import-jobs/' . rawurlencode($jobId), 'GET');
    }

    /**
     * Descarta / archiva el banner de un trabajo de importación de destinatarios.
     */
    public function dismissRecipientImportJob(string $jobId): array {
        return $this->request('/recipients/import-jobs/' . rawurlencode($jobId), 'DELETE');
    }
}
