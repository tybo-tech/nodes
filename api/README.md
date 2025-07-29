# 🚀 Start all containers
podman start nodes-container nodes-mysql-container nodes-phpmyadmin-container

# 🛑 Stop all containers
podman stop nodes-mysql-container nodes-phpmyadmin-container nodes-container

# 📋 Check running containers
podman ps

# 📋 Check all containers (running + exited)
podman ps -a

# 🧹 Optional: Remove containers
podman rm nodes-container nodes-mysql-container nodes-phpmyadmin-container

# 🧼 Optional: Prune all stopped containers
podman container prune

# 📦 If using podman-compose (with podman-compose.yml)
podman-compose up        # Start all
podman-compose down      # Stop and remove all

