<?php
require_once '../config.php';

// ========== FUNCIONES ==========
function registrar($pdo, $collection, $datos) {
    $resultado = ['pg' => false, 'mongo' => false, 'msg' => ''];
    
    // Insertar en PostgreSQL
    try {
        $stmt = $pdo->prepare("INSERT INTO estudiantes (nombre, email, edad, carrera) VALUES (?,?,?,?)");
        $resultado['pg'] = $stmt->execute([$datos['nombre'], $datos['email'], $datos['edad'], $datos['carrera']]);
    } catch(Exception $e) {
        $resultado['msg'] .= "PG Error: " . $e->getMessage();
    }
    
    // Insertar en MongoDB
    try {
        $doc = [
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'edad' => (int)$datos['edad'],
            'carrera' => $datos['carrera'],
            'fecha' => new MongoDB\BSON\UTCDateTime()
        ];
        $collection->insertOne($doc);
        $resultado['mongo'] = true;
    } catch(Exception $e) {
        $resultado['msg'] .= "Mongo Error: " . $e->getMessage();
    }
    
    return $resultado;
}

function listarPG($pdo) {
    return $pdo->query("SELECT * FROM estudiantes ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

function listarMongo($collection) {
    $docs = $collection->find([], ['sort' => ['fecha' => -1]]);
    $result = [];
    foreach($docs as $doc) {
        $result[] = [
            'id' => (string)$doc['_id'],
            'nombre' => $doc['nombre'],
            'email' => $doc['email'],
            'edad' => $doc['edad'],
            'carrera' => $doc['carrera']
        ];
    }
    return $result;
}

// ========== PROCESAR ==========
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'nombre' => trim($_POST['nombre']),
        'email' => trim($_POST['email']),
        'edad' => (int)$_POST['edad'],
        'carrera' => $_POST['carrera']
    ];
    
    $resultado = registrar($pdo, $collection, $datos);
    
    if ($resultado['pg'] && $resultado['mongo']) {
        $mensaje = "✅ ¡Éxito! Registrado en ambas bases de datos";
    } elseif ($resultado['pg']) {
        $error = "⚠️ Solo en PostgreSQL: " . $resultado['msg'];
    } elseif ($resultado['mongo']) {
        $error = "⚠️ Solo en MongoDB: " . $resultado['msg'];
    } else {
        $error = "❌ Error completo: " . $resultado['msg'];
    }
}

$estudiantesPG = listarPG($pdo);
$estudiantesMongo = listarMongo($collection);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estudiantes | PostgreSQL + MongoDB</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            text-align: center;
            color: white;
            margin-bottom: 30px;
            font-size: 2rem;
        }
        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .card h2 {
            margin-bottom: 20px;
            color: #333;
            border-left: 4px solid #667eea;
            padding-left: 15px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }
        input, select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 16px;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            background: #667eea;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
            font-weight: 600;
        }
        button:hover {
            background: #5a67d8;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background: #f7fafc;
            font-weight: 600;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-pg { background: #336791; color: white; }
        .badge-mongo { background: #4DB33D; color: white; }
        @media (max-width: 768px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📚 Gestión de Estudiantes</h1>
        
        <div class="card">
            <h2>➕ Nuevo Estudiante</h2>
            
            <?php if($mensaje): ?>
                <div class="alert-success"><?php echo $mensaje; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Nombre:</label>
                    <input type="text" name="nombre" required>
                </div>
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Edad:</label>
                    <input type="number" name="edad" required>
                </div>
                <div class="form-group">
                    <label>Carrera:</label>
                    <select name="carrera" required>
                        <option value="">Seleccionar</option>
                        <option>Ingeniería Informática</option>
                        <option>Ingeniería Civil</option>
                        <option>Medicina</option>
                        <option>Administración</option>
                        <option>Derecho</option>
                        <option>Psicología</option>
                    </select>
                </div>
                <button type="submit">💾 Guardar en PostgreSQL + MongoDB</button>
            </form>
        </div>
        
        <div class="grid">
            <div class="card">
                <h2><span class="badge badge-pg">PostgreSQL</span> Listado</h2>
                <?php if(count($estudiantesPG) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Email</th>
                                <th>Carrera</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($estudiantesPG as $e): ?>
                            <tr>
                                <td><?php echo $e['id']; ?></td>
                                <td><?php echo htmlspecialchars($e['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($e['email']); ?></td>
                                <td><?php echo htmlspecialchars($e['carrera']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #718096; text-align: center;">No hay estudiantes registrados</p>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h2><span class="badge badge-mongo">MongoDB</span> Listado</h2>
                <?php if(count($estudiantesMongo) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Email</th>
                                <th>Carrera</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($estudiantesMongo as $e): ?>
                            <tr>
                                <td><?php echo substr($e['id'], -6); ?>...</td>
                                <td><?php echo htmlspecialchars($e['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($e['email']); ?></td>
                                <td><?php echo htmlspecialchars($e['carrera']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #718096; text-align: center;">No hay estudiantes registrados</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>