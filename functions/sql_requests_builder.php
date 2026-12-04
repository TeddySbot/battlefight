<?php

class SqlBuilder{
    public string $table;
    public bool $security = false;

    public function __construct(string $table)
	{
        $this->table = DB_PREFIXE.$table;
    }

    public function buildRequest(array $req): string{
        $res = implode (" ", $req);
        return $res;
    }

    public function authorize(): void{
        $this->security = true;
    }
}

class SqlBuilderWhere extends SqlBuilder{
    public array $where = array();

    public function where(string $where){
        $this->where[] = "(".$where.")";
    }

    public function where_like(string $field, string $like){
        $this->where("{$field} LIKE {$like}");
    }

    public function where_in(string $field, array $list){
        if (count($list) === 0) {
            return;
        }

        $this->where("{$field} IN (" . implode(", ", $list) . ")");
    }
}

class SqlbSelect extends SqlBuilderWhere{
    public array $fields = array();
    public array $innerjoin = array();
    public string $groupby = "";
    public string $orderby = "";
    public string $limit = "";
    

    public function __construct(string $table)
	{
        parent::__construct($table);
    }

    public function request(): string{
        $req = array("SELECT");
        if(count($this->fields) == 0){
            $req[] = "*";
        } else {
            $req[] = implode(", ", $this->fields);
        }

        $req[] = "FROM {$this->table}";

        if(count($this->innerjoin) > 0){
            $req[] = implode(" ", $this->innerjoin);
        }

        $req[] = "WHERE";
        if(count($this->where) == 0){
            $req[] = "1";
        } else {
            $req[] = implode(" AND ", $this->where);
        }

        if($this->groupby != ""){
            $req[] = "GROUP BY {$this->groupby}";
        }

        if($this->orderby != ""){
            $req[] = "ORDER BY {$this->orderby}";
        }

        if($this->limit != ""){
            $req[] = "LIMIT {$this->limit}";
        }

        return parent::buildRequest($req);
    }

    public function fields(array $fields){
        $this->fields = $fields;
    }

    public function countas(string $as){
        $this->fields[] = "COUNT(*) AS {$as}";
    }

    public function max(string $field){
        $this->fields[] = "MAX({$field}) AS max_{$field}";
    }

     public function min(string $field){
        $this->fields[] = "MIN({$field}) AS min_{$field}";
    }

     public function sum(string $field){
        $this->fields[] = "SUM({$field}) AS sum_{$field}";
    }

    public function avg(string $field){
        $this->fields[] = "AVG({$field}) AS avg_{$field}";
    }

    public function innerjoin($table_j, $field, $field_j){
        $table_j = DB_PREFIXE.$table_j;
        $this->innerjoin[] = "INNER JOIN {$table_j} ON {$table_j}.{$field_j} = {$this->table}.{$field}";
    }

    public function innerjoin_same($table_j, $field){
        $table_j = DB_PREFIXE.$table_j;
        $this->innerjoin[] = "INNER JOIN {$table_j} ON {$table_j}.{$field} = {$this->table}.{$field}";
    }

    public function groupby(string $field){
        $this->groupby = $field;
    }

    public function orderby(string $orders){
       $this->orderby = $orders;
    }

     public function orderby_arr(array $orders){
        if(count($orders) > 0){
            $this->orderby = implode(", ", $orders);
        }
    }

    public function limit(int $number){
        $this->limit = $number;
    }
}

class SqlbInsert extends SqlBuilder{
    public array $fields = array();
    public array $values = array();

    public function __construct(string $_table)
	{
        parent::__construct($_table);
    }

    public function request(): string{
        if(count($this->fields) == 0 || count($this->fields) != count($this->values)){
            return ""; //error;
        }

        $req = array("INSERT INTO {$this->table}");
        $req[] = "(".implode(", ", $this->fields).")";
        $req[] = "VALUES";
        $req[] = "(".implode(", ", $this->values).")";

        return parent::buildRequest($req);
    }

    public function fields(array $fields){
        $this->fields = $fields;
    }

    public function values(array $values){
        $this->values = $values;
    }
}

class SqlbUpdate extends SqlBuilderWhere{
    public array $set = array();

    public function __construct(string $_table)
	{
        parent::__construct($_table);
    }

    public function request(): string{
        if(count($this->set) == 0){
            return ""; //error;
        }

        if(count($this->where) == 0 && !$this->security){
            //opération risquée
            return "";
        }

        $req = array("UPDATE {$this->table}");

        $req[] = "SET";
        $req[] = implode(", ", $this->set);

        $req[] = "WHERE";
        if(count($this->where) == 0){
            $req[] = "1";
        } else {
            $req[] = implode(" AND ", $this->where);
        }

        return parent::buildRequest($req);
    }

    public function set(string $set){
        $this->set[] = $set;
    }
}

class SqlbDelete extends SqlBuilderWhere{

    public function __construct(string $_table)
	{
        parent::__construct($_table);
    }

    public function request(): string{
        if(count($this->where) == 0 && !$this->security){
            //opération risquée
            return "";
        }

        $req = array("DELETE FROM {$this->table}");

        $req[] = "WHERE";
        if(count($this->where) == 0){
            $req[] = "1";
        } else {
            $req[] = implode(" AND ", $this->where);
        }

        return parent::request($req);
    }
}

class SqlRequest{
    private static function prepare(string $query, array $param_binds = [], bool $debug = false): PDOStatement{
        if ($debug) {
            sql_debug($query, $param_binds);
        }
        $pdo = BDD::get();
        $request = $pdo->prepare($query);

        /*
        foreach ($param_binds as $key => $param) {
            $type = match (true) {
                is_int($param) => PDO::PARAM_INT,
                is_bool($param) => PDO::PARAM_BOOL,
                is_null($param) => PDO::PARAM_NULL,
                is_resource($param) => PDO::PARAM_LOB,
                default => PDO::PARAM_STR
            };

            $request->bindValue($key, $param, $type);
        }
        */

        foreach ($param_binds as $key => $param) {
            if (is_int($param)) {
                $type = PDO::PARAM_INT;
            } elseif (is_bool($param)) {
                $type = PDO::PARAM_BOOL;
            } elseif (is_null($param)) {
                $type = PDO::PARAM_NULL;
            } elseif (is_resource($param)) {
                $type = PDO::PARAM_LOB;
            } else {
                $type = PDO::PARAM_STR;
            }

            $request->bindValue($key, $param, $type);
        }

        $request->execute();

        return $request;
    }

    public static function execute(string $query, array $param_binds = [], $debug = false){
        return self::prepare($query, $param_binds, $debug);
    }

    public static function insert(string $query, array $param_binds = [], $debug = false){
        $request = self::prepare($query, $param_binds, $debug);

        return BDD::get()->lastInsertId();
    }

    public static function select(string $query, array $param_binds = [], $debug = false){
        $request = self::prepare($query, $param_binds, $debug);

        return $request->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function select_one(string $query, array $param_binds = [], $debug = false){
        $request = self::prepare($query, $param_binds, $debug);

        $data = $request->fetch(PDO::FETCH_ASSOC);

        if ($data === false) {
            throw new NotFoundException();
        }

        if ($request->fetch(PDO::FETCH_ASSOC) !== false) {
            throw new UnexpectedValueException(
                "Plusieurs résultats retournés par select_one()."
            );
        }

        return $data;
    }
}