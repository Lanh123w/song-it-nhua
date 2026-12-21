<?php
final class CloudSession implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
    public function __construct(private PDO $db) {}
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string {
        $q = $this->db->prepare('SELECT payload FROM web_sessions WHERE id=? AND expires>?');
        $q->execute([hash('sha256',$id), time()]);
        return (string)$q->fetchColumn();
    }
    public function validateId(string $id): bool { return $this->read($id) !== ''; }
    public function write(string $id, string $data): bool {
        if ($data === '') return $this->destroy($id);
        return $this->db->prepare('INSERT INTO web_sessions(id,payload,expires) VALUES(?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload),expires=VALUES(expires)')
            ->execute([hash('sha256',$id),$data,time()+86400]);
    }
    public function updateTimestamp(string $id, string $data): bool {
        return $this->db->prepare('UPDATE web_sessions SET expires=? WHERE id=?')->execute([time()+86400,hash('sha256',$id)]);
    }
    public function destroy(string $id): bool {
        return $this->db->prepare('DELETE FROM web_sessions WHERE id=?')->execute([hash('sha256',$id)]);
    }
    public function gc(int $max_lifetime): int|false {
        return $this->db->exec('DELETE FROM web_sessions WHERE expires<UNIX_TIMESTAMP() LIMIT 500');
    }
}
