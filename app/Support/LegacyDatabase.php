<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
class LegacyDatabase {
 public function all(string $sql,array $params=[]): array { return array_map(fn($r)=>(array)$r, DB::select($sql,$params)); }
 public function first(string $sql,array $params=[]): ?array { $rows=$this->all($sql,$params); return $rows[0]??null; }
 public function scalar(string $sql,array $params=[]): mixed { $row=$this->first($sql,$params); return $row?array_values($row)[0]:null; }
 public function execute(string $sql,array $params=[]): int { return DB::affectingStatement($sql,$params); }
 public function insert(string $sql,array $params=[]): int { DB::insert($sql,$params); return (int)DB::getPdo()->lastInsertId(); }
 public function transaction(callable $callback): mixed { return DB::transaction($callback,3); }
 public function driver(): string { return DB::connection()->getDriverName(); }
}
