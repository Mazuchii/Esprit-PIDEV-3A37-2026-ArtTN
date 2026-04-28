package edu.sponsor.tools;

public final class EventDisplayUtils {

    private EventDisplayUtils() {
    }

    public static String gradientForCategory(String categorie) {
        String normalized = categorie == null ? "" : categorie.trim().toLowerCase();
        switch (normalized) {
            case "danse":
                return "linear-gradient(to right, #f59e0b, #fbbf24)";
            case "theatre":
            case "théâtre":
                return "linear-gradient(to right, #3b82f6, #60a5fa)";
            case "musique":
                return "linear-gradient(to right, #8b5cf6, #a78bfa)";
            case "poterie":
                return "linear-gradient(to right, #10b981, #34d399)";
            default:
                return "linear-gradient(to right, #7c3aed, #c084fc)";
        }
    }

    public static String badgeStyleForCategory(String categorie) {
        String normalized = categorie == null ? "" : categorie.trim().toLowerCase();
        switch (normalized) {
            case "danse":
                return "-fx-background-color: #fff7ed; -fx-text-fill: #c2410c; -fx-padding: 4 10; -fx-background-radius: 12;";
            case "theatre":
            case "théâtre":
                return "-fx-background-color: #eff6ff; -fx-text-fill: #1d4ed8; -fx-padding: 4 10; -fx-background-radius: 12;";
            case "musique":
                return "-fx-background-color: #f5f3ff; -fx-text-fill: #6d28d9; -fx-padding: 4 10; -fx-background-radius: 12;";
            case "poterie":
                return "-fx-background-color: #dcfce7; -fx-text-fill: #166534; -fx-padding: 4 10; -fx-background-radius: 12;";
            default:
                return "-fx-background-color: #f3f4f6; -fx-text-fill: #374151; -fx-padding: 4 10; -fx-background-radius: 12;";
        }
    }
}
