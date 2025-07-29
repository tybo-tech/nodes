<?php

class AuditService
{
    private $nodeRepository;
    private $enabled;

    public function __construct($db, $enabled = true)
    {
        $this->nodeRepository = new NodeRepository($db);
        $this->enabled = $enabled;
    }

    /**
     * Log a node operation for audit trail
     */
    public function logOperation($operation, $nodeId, $oldData = null, $newData = null, $userId = null)
    {
        if (!$this->enabled) return;

        $auditData = [
            'operation' => $operation, // 'create', 'update', 'delete'
            'node_id' => $nodeId,
            'user_id' => $userId,
            'timestamp' => date('Y-m-d H:i:s'),
            'old_data' => $oldData,
            'new_data' => $newData,
            'changes' => $this->calculateChanges($oldData, $newData)
        ];

        // Log to audit collection (you could create an 'audit' collection type)
        try {
            $this->nodeRepository->add('audit', $auditData);
        } catch (Exception $e) {
            // Don't let audit failures break the main operation
            error_log("Audit logging failed: " . $e->getMessage());
        }
    }

    /**
     * Calculate what changed between old and new data
     */
    private function calculateChanges($oldData, $newData)
    {
        if (!$oldData || !$newData) return null;

        $changes = [];
        
        // Find added/modified fields
        foreach ($newData as $key => $newValue) {
            if (!isset($oldData[$key])) {
                $changes['added'][$key] = $newValue;
            } elseif ($oldData[$key] !== $newValue) {
                $changes['modified'][$key] = [
                    'from' => $oldData[$key],
                    'to' => $newValue
                ];
            }
        }
        
        // Find removed fields
        foreach ($oldData as $key => $oldValue) {
            if (!isset($newData[$key])) {
                $changes['removed'][$key] = $oldValue;
            }
        }

        return $changes;
    }

    /**
     * Get audit trail for a specific node
     */
    public function getNodeAuditTrail($nodeId)
    {
        // This would require implementing a search in NodeRepository
        // For now, return a placeholder
        return [
            'node_id' => $nodeId,
            'audit_entries' => [],
            'message' => 'Audit trail feature requires audit collection setup'
        ];
    }

    /**
     * Enable/disable audit logging
     */
    public function setEnabled($enabled)
    {
        $this->enabled = $enabled;
    }
}
