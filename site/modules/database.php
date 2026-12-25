<?php

class Database
{
    private PDO $connection;

    public function __construct(string $dsn, string $username, string $password)
    {
        $this->connection = new PDO($dsn, $username, $password);

        $this->connection->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $this->connection->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE,
            PDO::FETCH_ASSOC
        );
    }

    public function Execute($sql)
    {
        return $this->connection->exec($sql);
    }

    public function Fetch($sql)
    {
        $statement = $this->connection->query($sql);
        return $statement->fetchAll();
    }

    public function Create($table, $data)
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));

        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";

        $statement = $this->connection->prepare($sql);
        $statement->execute($data);

        return $this->connection->lastInsertId();
    }

    public function Read($table, $id)
    {
        $statement = $this->connection->prepare(
            "SELECT * FROM $table WHERE id = :id"
        );

        $statement->execute(['id' => $id]);

        return $statement->fetch();
    }

    public function Update($table, $id, $data)
    {
        $fields = [];

        foreach (array_keys($data) as $column) {
            $fields[] = "$column = :$column";
        }

        $sql = "UPDATE $table SET " . implode(', ', $fields) . " WHERE id = :id";

        $data['id'] = $id;

        $statement = $this->connection->prepare($sql);

        return $statement->execute($data);
    }

    public function Delete($table, $id)
    {
        $statement = $this->connection->prepare(
            "DELETE FROM $table WHERE id = :id"
        );

        return $statement->execute(['id' => $id]);
    }

    public function Count($table)
    {
        $statement = $this->connection->query(
            "SELECT COUNT(*) FROM $table"
        );

        return (int) $statement->fetchColumn();
    }
}
