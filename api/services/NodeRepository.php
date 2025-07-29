<?php

class NodeRepository
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * Add a new node to the database
     */
    public function add($type, $data, $parentId = null)
    {
        $query = "INSERT INTO nodes (type, data, parent_id) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            $type,
            json_encode($data),
            $parentId
        ]);
        return $this->conn->lastInsertId();
    }

    /**
     * Update an existing node
     */
    public function update($id, $data)
    {
        $query = "UPDATE nodes SET data = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            json_encode($data),
            $id
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Fetch node by ID (raw data without hydration)
     */
    public function getById($id)
    {
        $query = "SELECT * FROM nodes WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);

        if ($stmt->rowCount()) {
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            $item['data'] = json_decode($item['data'], true);
            return $item;
        }

        return null;
    }

    /**
     * Get multiple nodes by IDs
     */
    public function getByIds($ids)
    {
        if (empty($ids)) {
            return [];
        }

        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $query = "SELECT * FROM nodes WHERE id IN ($placeholders)";
        $stmt = $this->conn->prepare($query);
        $stmt->execute($ids);

        $results = [];
        while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $item['data'] = json_decode($item['data'], true);
            $results[] = $item;
        }

        return $results;
    }

    /**
     * Get all nodes by type
     */
    public function getByType($type)
    {
        $query = "SELECT * FROM nodes WHERE type = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$type]);

        $results = [];
        while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $item['data'] = json_decode($item['data'], true);
            $results[] = $item;
        }

        return $results;
    }

    /**
     * Search with optional filters
     */
    public function search($type = null, $parentId = null, $limit = null, $offset = null)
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

        if ($limit !== null) {
            $query .= " LIMIT ?";
            $params[] = $limit;
        }

        if ($offset !== null) {
            $query .= " OFFSET ?";
            $params[] = $offset;
        }

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);

        $results = [];
        while ($item = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $item['data'] = json_decode($item['data'], true);
            $results[] = $item;
        }

        return $results;
    }

    /**
     * Delete node by ID
     */
    public function delete($id)
    {
        $query = "DELETE FROM nodes WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Batch add nodes (transaction-safe)
     */
    public function addRange($items)
    {
        $this->conn->beginTransaction();
        try {
            $results = [];
            foreach ($items as $item) {
                $id = $this->add($item['type'], $item['data'], $item['parent_id'] ?? null);
                $results[] = $id;
            }
            $this->conn->commit();
            return $results;
        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    /**
     * Batch update nodes (transaction-safe)
     */
    public function updateRange($items)
    {
        $this->conn->beginTransaction();
        try {
            $results = [];
            foreach ($items as $item) {
                $success = $this->update($item['id'], $item['data']);
                $results[] = $success;
            }
            $this->conn->commit();
            return $results;
        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    /**
     * Count nodes by type
     */
    public function countByType($type)
    {
        $query = "SELECT COUNT(*) FROM nodes WHERE type = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$type]);
        return $stmt->fetchColumn();
    }

    /**
     * Check if node exists
     */
    public function exists($id)
    {
        $query = "SELECT 1 FROM nodes WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }
}
