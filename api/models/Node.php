<?php

/**
 * @deprecated This monolithic Node class is deprecated. 
 * Use the new OOP services instead:
 * - NodeSaver for high-level operations
 * - NodeRepository for low-level DB operations
 * - CollectionResolver for schema operations
 * - RelationshipResolver for hydration
 * - ReverseRelationshipSync for relationship management
 */
class Node
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
        
        // Log deprecation warning
        error_log("DEPRECATED: Node class is deprecated. Use OOP services instead.");
    }

    // Add a new node
    public function add($type, $data, $parentId = null)
    {
        $query = "INSERT INTO nodes (type, data, parent_id) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            $type,
            json_encode($data),
            $parentId
        ]);
        $id = $this->conn->lastInsertId();
        return $this->getById($id);
    }

    // Update an existing node
    public function update($id, $data)
    {
        $query = "UPDATE nodes SET data = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            json_encode($data),
            $id
        ]);
        return $this->getById($id);
    }

    // Fetch node by ID
    public function getById($id)
    {
        $query = "SELECT * FROM nodes WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);

        if ($stmt->rowCount()) {
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            $item['data'] = json_decode($item['data']);
            return $item;
        }

        return null;
    }

    // Get all nodes by type
    public function getByType($type)
    {
        $query = "SELECT * FROM nodes WHERE type = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$type]);

        $results = [];
        while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $item['data'] = json_decode($item['data']);
            $results[] = $item;
        }

        return $results;
    }

    // Search with optional filters
    public function search($type = null, $parentId = null)
    {
        $query = "SELECT * FROM nodes WHERE 1=1";
        $params = [];

        if ($type !== null) {
            $query .= " AND type = ?";
            $params[] = $type;
        }

        if ($parentId !== null) {
            $query .= " AND parent_id = ?";
            $params[] = $parentId;
        }

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);

        $results = [];
        while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $item['data'] = json_decode($item['data']);
            $results[] = $item;
        }

        return $results;
    }

    // Delete node by ID
    public function delete($id)
    {
        $query = "DELETE FROM nodes WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    // Batch add
    public function addRange($items)
    {
        $this->conn->beginTransaction();
        try {
            $results = [];
            foreach ($items as $item) {
                $results[] = $this->add($item->type, $item->data, $item->parent_id ?? null);
            }
            $this->conn->commit();
            return $results;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['ERROR', $e->getMessage()];
        }
    }

    // Batch update
    public function updateRange($items)
    {
        $this->conn->beginTransaction();
        try {
            $results = [];
            foreach ($items as $item) {
                $results[] = $this->update($item->id, $item->data);
            }
            $this->conn->commit();
            return $results;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['ERROR', $e->getMessage()];
        }
    }
}
