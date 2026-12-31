import java.io.InputStream;
import java.nio.charset.StandardCharsets;
import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.ResultSet;
import java.sql.ResultSetMetaData;
import java.sql.Statement;
import java.util.Properties;

public class FluxJdbcCollector {
    private static final int MAX_ROWS = 10000;

    private static String jsonString(String value) {
        StringBuilder output = new StringBuilder("\"");
        for (int index = 0; index < value.length(); index++) {
            char character = value.charAt(index);
            switch (character) {
                case '\"':
                    output.append("\\\"");
                    break;
                case '\\':
                    output.append("\\\\");
                    break;
                case '\b':
                    output.append("\\b");
                    break;
                case '\f':
                    output.append("\\f");
                    break;
                case '\n':
                    output.append("\\n");
                    break;
                case '\r':
                    output.append("\\r");
                    break;
                case '\t':
                    output.append("\\t");
                    break;
                default:
                    if (character < 0x20) {
                        output.append(String.format("\\u%04x", (int) character));
                    } else {
                        output.append(character);
                    }
            }
        }
        return output.append("\"").toString();
    }

    private static String jsonValue(Object value) {
        if (value == null) {
            return "null";
        }
        if (value instanceof Boolean) {
            return value.toString();
        }
        if (value instanceof Double && !Double.isFinite((Double) value)) {
            return jsonString(value.toString());
        }
        if (value instanceof Float && !Float.isFinite((Float) value)) {
            return jsonString(value.toString());
        }
        if (value instanceof Number) {
            return value.toString();
        }
        return jsonString(value.toString());
    }

    private static Connection openConnection(String url, Properties properties) throws Exception {
        if ("sqlite".equals(System.getenv("FLUX_JDBC_DRIVER"))) {
            Class<?> configClass = Class.forName("org.sqlite.SQLiteConfig");
            Object config = configClass.getConstructor().newInstance();
            configClass.getMethod("setReadOnly", boolean.class).invoke(config, true);
            return (Connection) configClass.getMethod("createConnection", String.class).invoke(config, url);
        }
        Connection connection = DriverManager.getConnection(url, properties);
        connection.setReadOnly(true);
        return connection;
    }

    public static void main(String[] args) throws Exception {
        InputStream input = System.in;
        String query = new String(input.readAllBytes(), StandardCharsets.UTF_8);
        String url = System.getenv("FLUX_JDBC_URL");
        String user = System.getenv("FLUX_JDBC_USER");
        String password = System.getenv("FLUX_JDBC_PASSWORD");
        Properties properties = new Properties();
        properties.setProperty("user", user == null ? "" : user);
        properties.setProperty("password", password == null ? "" : password);

        try (Connection connection = openConnection(url, properties)) {
            try (Statement statement = connection.createStatement()) {
                statement.setQueryTimeout(60);
                statement.setMaxRows(MAX_ROWS + 1);
                try (ResultSet resultSet = statement.executeQuery(query)) {
                    ResultSetMetaData metadata = resultSet.getMetaData();
                    int columnCount = metadata.getColumnCount();
                    StringBuilder output = new StringBuilder("{\"colonnes\":[");
                    for (int column = 1; column <= columnCount; column++) {
                        if (column > 1) {
                            output.append(',');
                        }
                        String label = metadata.getColumnLabel(column);
                        if (label == null || label.isEmpty()) {
                            label = metadata.getColumnName(column);
                        }
                        output.append(jsonString(label));
                    }
                    output.append("],\"lignes\":[");
                    int rowCount = 0;
                    while (resultSet.next()) {
                        rowCount++;
                        if (rowCount > MAX_ROWS) {
                            throw new IllegalArgumentException("La requête JDBC ne peut pas retourner plus de 10000 lignes.");
                        }
                        if (rowCount > 1) {
                            output.append(',');
                        }
                        output.append('[');
                        for (int column = 1; column <= columnCount; column++) {
                            if (column > 1) {
                                output.append(',');
                            }
                            output.append(jsonValue(resultSet.getObject(column)));
                        }
                        output.append(']');
                    }
                    if (rowCount == 0) {
                        throw new IllegalArgumentException("La requête JDBC n’a retourné aucune ligne.");
                    }
                    output.append("]}");
                    byte[] response = output.toString().getBytes(StandardCharsets.UTF_8);
                    System.out.write(response, 0, response.length);
                    System.out.flush();
                }
            }
        }
    }
}
