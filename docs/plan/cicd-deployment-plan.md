# CI/CD Deployment Plan: Node-RED Simulator

**Date:** January 30, 2026
**Target Environment:** Kubernetes Cluster (Production/Host)
**Domain:** `mqtt-simulator.$BASE_ENDPOINT_URL`
**Architecture:** Mono-repo (all-in-one)

---

## 1. Executive Summary

This document outlines the strategy to deploy the Node-RED Simulator as a **Multi-Container Pod** on Kubernetes. The deployment prioritizes data consistency between the Node-RED backend and the Laravel Web UI using shared volumes, while strictly enforcing HTTPS (Port 443) for the Web Interface.

## 2. Architecture Strategy

### 2.1 The "Sidecar" Pattern

We will deploy a single Pod containing two containers:

1.  **`nodered`**: Runs the simulator engine (Port 1880).
2.  **`webui`**: Runs the Laravel Control Panel (Port 443).

### 2.2 Project Structure

```
nodered-simulator/
├── .gitlab-ci.yml                        # CI/CD pipeline (build + deploy)
├── docker/
│   ├── nodered/
│   │   └── Dockerfile                    # Node-RED image
│   └── web-ui/
│       ├── Dockerfile                    # Web UI image
│       └── nginx.conf                    # Nginx with SSL
├── functions/                            # Node-RED function code
├── flows/                                # Node-RED flows
├── config/                               # Configuration files
├── web-ui/                               # Laravel application
└── nodered-simulator/                    # Kubernetes manifests
    └── nodered-simulator-0-app.yml       # All K8s resources
```

### 2.3 Data Persistence (`hostPath`)

To align with existing project conventions (`jenkins`, `edge`), we use `hostPath` volumes.

- **Path on Host**: `/mnt/data/nodered-simulator/shared-data`
- **Mounted Path**: `/shared-data`
- **Purpose**: Shared storage for `managed_config.json` (config syncing) and `database.sqlite` (Web UI data).

### 2.4 Network & Ingress

- **HTTPS Only**: The Web UI container will terminate SSL internally (self-signed) and listen on Port 443.
- **Ingress**: Traefik `IngressRoute` handles external traffic, routing `websecure` (443) entrypoints to the Service.
- **ServersTransport**: Required to allow Traefik to connect to self-signed SSL backend.

---

## 3. Implementation Steps

### Step 1: Docker & Nginx Configuration

**Goal**: Ensure Web UI listens on Port 443 with SSL.

1.  **Modify `docker/web-ui/Dockerfile`**:
    - Install `openssl`.
    - Add a step to generate a self-signed certificate (`server.crt`, `server.key`) to `/etc/nginx/ssl/` during the build or entrypoint execution.

2.  **Modify `docker/web-ui/nginx.conf`**:
    - Update `listen 80;` to `listen 443 ssl;`.
    - Add SSL directives:
      ```nginx
      ssl_certificate /etc/nginx/ssl/server.crt;
      ssl_certificate_key /etc/nginx/ssl/server.key;
      ```

### Step 2: Kubernetes Manifests

**File**: `nodered-simulator/nodered-simulator-0-app.yml`

Create a single structured YAML file containing all resources:

#### 2.1 ServersTransport (for self-signed SSL)

Required for Traefik to accept self-signed certificates from the backend.

```yaml
apiVersion: traefik.io/v1alpha1
kind: ServersTransport
metadata:
  name: nodered-insecure-transport
  namespace: default
spec:
  insecureSkipVerify: true
```

#### 2.2 Deployment

```yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: nodered-simulator
  namespace: default
spec:
  replicas: 1
  strategy:
    type: Recreate    # CRITICAL: Ensures SQLite file lock is released before restart
  selector:
    matchLabels:
      app: nodered-simulator
  template:
    metadata:
      labels:
        app: nodered-simulator
    spec:
      nodeSelector:
        kubernetes.io/hostname: server-01    # Pin to specific node for hostPath
      containers:
        # Node-RED Container
        - name: nodered
          image: $REGISTRY_IMAGE_NAME/nodered:$REGISTRY_IMAGE_TAG
          imagePullPolicy: Always
          ports:
            - containerPort: 1880
          resources:
            requests:
              memory: "256Mi"
            limits:
              memory: "512Mi"
          volumeMounts:
            - name: shared-data
              mountPath: /shared-data
            - name: localtime
              mountPath: /etc/localtime
              readOnly: true

        # Web UI Container
        - name: webui
          image: $REGISTRY_IMAGE_NAME/webui:$REGISTRY_IMAGE_TAG
          imagePullPolicy: Always
          ports:
            - containerPort: 443
          resources:
            requests:
              memory: "128Mi"
            limits:
              memory: "256Mi"
          livenessProbe:
            httpGet:
              path: /
              port: 443
              scheme: HTTPS
            initialDelaySeconds: 30
            periodSeconds: 10
          readinessProbe:
            httpGet:
              path: /
              port: 443
              scheme: HTTPS
            initialDelaySeconds: 5
            periodSeconds: 5
          volumeMounts:
            - name: shared-data
              mountPath: /shared-data
            - name: localtime
              mountPath: /etc/localtime
              readOnly: true

      volumes:
        - name: shared-data
          hostPath:
            path: /mnt/data/nodered-simulator/shared-data
        - name: localtime
          hostPath:
            path: /etc/localtime
```

#### 2.3 Service

```yaml
apiVersion: v1
kind: Service
metadata:
  name: nodered-simulator
  namespace: default
spec:
  type: NodePort
  selector:
    app: nodered-simulator
  ports:
    - name: webui
      port: 443
      targetPort: 443
    - name: nodered
      port: 1880
      targetPort: 1880
```

#### 2.4 IngressRoute

```yaml
apiVersion: traefik.io/v1alpha1
kind: IngressRoute
metadata:
  name: nodered-simulator-websecure
  namespace: default
spec:
  entryPoints:
    - websecure
  routes:
    - match: Host(`mqtt-simulator.$BASE_ENDPOINT_URL`)
      kind: Rule
      services:
        - name: nodered-simulator
          port: 443
          serversTransport: nodered-insecure-transport
  tls:
    secretName: tls-secret
```

### Step 3: CI/CD Pipeline

**File**: `.gitlab-ci.yml`

```yaml
stages:
  - build
  - deploy

variables:
  REGISTRY_IMAGE_NAME: "registry.rpro.digitalsmart.city/simulator"
  RUNNER_DOCKER_HOST_PWD: "/home/gitlab-runner/builds/$CI_RUNNER_SHORT_TOKEN/0/$CI_PROJECT_PATH"

default:
  tags:
    - internal-server

before_script:
  - find . -type f -exec sed -i "s|\$BASE_ENDPOINT_URL|${BASE_ENDPOINT_URL}|g" {} +
  - find . -type f -exec sed -i "s|\$REGISTRY_IMAGE_NAME|${REGISTRY_IMAGE_NAME}|g" {} +
  - find . -type f -exec sed -i "s|\$REGISTRY_IMAGE_TAG|${REGISTRY_IMAGE_TAG}|g" {} +

# Build Node-RED image
build-nodered:
  stage: build
  only:
    refs:
      - main
    changes:
      - docker/nodered/**/*
      - functions/**/*
      - flows/**/*
      - config/**/*
  except:
    changes:
      - "**/*.md"
  variables:
    REGISTRY_IMAGE_TAG: "$CI_COMMIT_SHORT_SHA"
  script:
    - echo "$GITLAB_REGISTRY_PASSWORD" | docker login --username $GITLAB_REGISTRY_USER --password-stdin registry.rpro.digitalsmart.city
    - docker buildx build -t $REGISTRY_IMAGE_NAME/nodered:$REGISTRY_IMAGE_TAG --push -f docker/nodered/Dockerfile .
  when: manual

# Build Web UI image
build-webui:
  stage: build
  only:
    refs:
      - main
    changes:
      - docker/web-ui/**/*
      - web-ui/**/*
  except:
    changes:
      - "**/*.md"
  variables:
    REGISTRY_IMAGE_TAG: "$CI_COMMIT_SHORT_SHA"
  script:
    - echo "$GITLAB_REGISTRY_PASSWORD" | docker login --username $GITLAB_REGISTRY_USER --password-stdin registry.rpro.digitalsmart.city
    - docker buildx build -t $REGISTRY_IMAGE_NAME/webui:$REGISTRY_IMAGE_TAG --push -f docker/web-ui/Dockerfile .
  when: manual

# Deploy to Kubernetes
deploy-nodered-simulator:
  stage: deploy
  only:
    refs:
      - main
    changes:
      - nodered-simulator/**/*
  except:
    changes:
      - nodered-simulator/**/*.md
  variables:
    NODERED_DATA_DIR: "/mnt/data/nodered-simulator/shared-data"
    REGISTRY_IMAGE_TAG: "$CI_COMMIT_SHORT_SHA"
  script:
    # 1. Prepare Host Directory
    - docker run --interactive --rm --env NODERED_DATA_DIR --volume /mnt/data:/mnt/data alpine:latest /bin/sh -c "mkdir -pv $NODERED_DATA_DIR && chown -R 1000:1000 $NODERED_DATA_DIR"
    # 2. Apply Manifests
    - kubectl apply -f nodered-simulator/
  when: manual
```

---

## 4. Critical Points & Concerns

### 4.1. `hostPath` and Node Affinity

- **Risk**: `hostPath` saves files to a _specific node's filesystem_. If the Pod is rescheduled to a _different node_, **data will be lost** (or rather, left behind on the old node).
- **Mitigation**: The Deployment includes `nodeSelector` to pin the Simulator to `server-01`. Update this hostname to match your target node:
  ```yaml
  nodeSelector:
    kubernetes.io/hostname: server-01
  ```

### 4.2. SQLite Database Limitations

- **Concurrency**: SQLite is not designed for high concurrency or network filesystems (NFS). Using `hostPath` is safer than NFS, but still requires the `Recreate` deployment strategy to avoid database corruption during updates.
- **Scaling**: You **cannot scale replicas > 1**. Multiple pods writing to the same SQLite file will corrupt it.

### 4.3. Deployment Strategy: Recreate

- **Why**: The `Recreate` strategy ensures the old pod fully terminates (releasing SQLite file locks) before the new pod starts.
- **Trade-off**: Brief downtime during deployments. For this simulator use case, this is acceptable.

### 4.4. Image Tagging

- Images are tagged with `$CI_COMMIT_SHORT_SHA` for traceability.
- `imagePullPolicy: Always` ensures Kubernetes pulls the latest image even if the tag appears unchanged.

### 4.5. Build Stage Requirements

The CI/CD pipeline includes separate build jobs for each component:

| Job | Triggers On Changes To |
|-----|------------------------|
| `build-nodered` | `docker/nodered/**`, `functions/**`, `flows/**`, `config/**` |
| `build-webui` | `docker/web-ui/**`, `web-ui/**` |
| `deploy-nodered-simulator` | `nodered-simulator/**` |

All jobs exclude markdown files (`**/*.md`) to prevent unnecessary builds.

---

## 5. Future Expansion (`cctv-simulator`)

The structure is designed to be extensible. For the future CCTV project:

1.  Create `cctv-simulator/cctv-simulator-0-app.yml`.
2.  Define a new IngressRoute for `cctv-simulator.$BASE_ENDPOINT_URL`.
3.  Add matching build and deploy jobs in `.gitlab-ci.yml`.

This maintains isolation while sharing the same deployment patterns.

---

## 6. Implementation Phases & Tasks

### Phase 1: Docker Image Preparation ✅
*Goal: Prepare Docker images with SSL support*

| # | Task | File(s) to Modify | Status |
|---|------|-------------------|--------|
| 1.1 | Install `openssl` in Web UI Dockerfile | `docker/web-ui/Dockerfile` | ✅ |
| 1.2 | Add self-signed certificate generation (entrypoint or build) | `docker/web-ui/entrypoint.sh` | ✅ |
| 1.3 | Update nginx to listen on 443 with SSL | `docker/web-ui/nginx.conf` | ✅ |
| 1.4 | Test Web UI container locally (verify HTTPS works) | Local Docker | ⏭️ Skip |

---

### Phase 2: Kubernetes Manifests ✅
*Goal: Create deployment resources*

| # | Task | File to Create/Modify | Status |
|---|------|----------------------|--------|
| 2.1 | Create `ServersTransport` for self-signed SSL | `nodered-simulator/nodered-simulator-0-app.yml` | ✅ |
| 2.2 | Create `Deployment` (2 containers, hostPath volumes) | `nodered-simulator/nodered-simulator-0-app.yml` | ✅ |
| 2.3 | Create `Service` (NodePort, ports 443 + 1880) | `nodered-simulator/nodered-simulator-0-app.yml` | ✅ |
| 2.4 | Create `IngressRoute` (Traefik, HTTPS) | `nodered-simulator/nodered-simulator-0-app.yml` | ✅ |
| 2.5 | Update `nodeSelector` hostname to match target node | `nodered-simulator/nodered-simulator-0-app.yml` | 🔄 Pending (use `server-01` or update) |

---

### Phase 3: CI/CD Pipeline ✅
*Goal: Configure GitLab CI/CD for build and deploy*

| # | Task | File to Create | Status |
|---|------|----------------|--------|
| 3.1 | Create `.gitlab-ci.yml` with stages (build, deploy) | `.gitlab-ci.yml` | ✅ |
| 3.2 | Add `before_script` for variable substitution | `.gitlab-ci.yml` | ✅ |
| 3.3 | Add `build-nodered` job | `.gitlab-ci.yml` | ✅ |
| 3.4 | Add `build-webui` job | `.gitlab-ci.yml` | ✅ |
| 3.5 | Add `deploy-nodered-simulator` job | `.gitlab-ci.yml` | ✅ |
| 3.6 | Configure GitLab CI/CD variables in GitLab UI | GitLab Settings | 🔄 Manual |

**Required GitLab CI/CD Variables:**
- `BASE_ENDPOINT_URL` (e.g., `rpro.digitalsmart.city`)
- `GITLAB_REGISTRY_USER`
- `GITLAB_REGISTRY_PASSWORD`

---

### Phase 4: Host Preparation ✅
*Goal: Prepare Kubernetes node for deployment*

| # | Task | Where | Status |
|---|------|-------|--------|
| 4.1 | Identify target node hostname (replace `server-01`) | K8s cluster | ✅ `intranet` |
| 4.2 | Ensure `/mnt/data/` exists on target node | Target node | ✅ |
| 4.3 | Verify `tls-secret` exists in `default` namespace | K8s cluster | ✅ |
| 4.4 | Verify Traefik is running with `websecure` entrypoint | K8s cluster | ✅ |
| 4.5 | Add `deploy-edge` job to `.gitlab-ci.yml` | CI/CD | ✅ |

**Verified on:** 2026-01-30
```bash
kubectl get pods -l app=edge-0-traefik   # Running
kubectl get svc edge-0-traefik           # NodePort 30001 (HTTP), 30002 (HTTPS)
kubectl get secret tls-secret            # OK
```

---

### Phase 5: Initial Deployment ✅
*Goal: Build images and deploy to Kubernetes*

| # | Task | Method | Status |
|---|------|--------|--------|
| 5.1 | Push code to `main` branch | Git | ✅ |
| 5.2 | Manually trigger `build-nodered` job | GitLab CI | ✅ |
| 5.3 | Manually trigger `build-webui` job | GitLab CI | ✅ |
| 5.4 | Manually trigger `deploy-nodered-simulator` job | GitLab CI | ✅ |

**Deployed:** 2026-01-31
- Image tag: `0ecebb38`
- Both containers running on node `intranet`

---

### Phase 6: Verification
*Goal: Confirm deployment is working*

| # | Task | Expected Result | Status |
|---|------|-----------------|--------|
| 6.1 | Access Web UI at `https://mqtt-simulator.$BASE_ENDPOINT_URL` | Login page loads | ☐ |
| 6.2 | Check pod status (`kubectl get pods`) | Both containers running | ☐ |
| 6.3 | Verify `/shared-data` mount (`kubectl exec`) | Files accessible | ☐ |
| 6.4 | Test config sync (edit in Web UI → check Node-RED) | Changes reflected | ☐ |
| 6.5 | Restart pod, verify SQLite data persists | Data intact | ☐ |
| 6.6 | Check Traefik logs for "Bad Gateway" errors | No errors | ☐ |

---

### Phase Summary

| Phase | Tasks | Description | Status |
|-------|-------|-------------|--------|
| **Phase 1** | 4 tasks | Docker images with SSL | ✅ Complete |
| **Phase 2** | 5 tasks | Kubernetes manifests | ✅ Complete |
| **Phase 3** | 6 tasks | CI/CD pipeline | ✅ Complete |
| **Phase 4** | 5 tasks | Host preparation | ✅ Complete |
| **Phase 5** | 4 tasks | Initial deployment | ✅ Complete |
| **Phase 6** | 6 tasks | Verification | 🔄 In Progress |
| **Total** | **30 tasks** | | **~95% Complete** |

> **Deployed:** 2026-01-31 | **Image Tag:** `0ecebb38` | **Node:** `intranet`

---

## 7. Verification Checklist

After deployment, verify:

- [ ] Web UI accessible at `https://mqtt-simulator.$BASE_ENDPOINT_URL`
- [ ] Node-RED accessible internally at port 1880
- [ ] `/shared-data` directory persists across pod restarts
- [ ] `managed_config.json` syncs between Node-RED and Web UI
- [ ] SQLite database survives pod recreation
- [ ] No "Bad Gateway" errors from Traefik
- [ ] Variable substitution working (`$BASE_ENDPOINT_URL` replaced)
- [ ] Manual deployment trigger works in GitLab CI

---

## 8. Implementation Notes & Lessons Learned

*Documented during implementation on 2026-01-31*

### 8.1 GitLab Runner Configuration

**Issue:** Runner registration with `glrt-` tokens doesn't support `--tag-list` flag.
```bash
# This fails:
gitlab-runner register --tag-list "internal-server" ...
# Error: "Runner configuration other than name and executor configuration is reserved"
```

**Solution:** Tags must be configured in GitLab UI after registration:
- Go to **Settings > CI/CD > Runners**
- Edit the runner and add tags manually

### 8.2 Files Required for Docker Build

**Issue:** Docker builds failed with "file not found" errors.

**Root Cause:** These files were in `.gitignore` but are required during build:
- `flows/flows.json` (for nodered image)
- `web-ui/package-lock.json` (for webui image)

**Solution:** Add exceptions to `.gitignore`:
```gitignore
# flows/flows.json  # Needed for Docker build - now tracked in git
package-lock.json
!web-ui/package-lock.json
```

Then force-add the files:
```bash
git add -f flows/flows.json
git add -f web-ui/package-lock.json
```

### 8.3 Docker Build & Push Strategy

**Issue:** `docker buildx build --push` failed with authentication errors.

**Root Cause:** BuildKit uses a separate builder container that doesn't inherit host Docker credentials.

**Solution:** Use separate `docker build` + `docker push`:
```yaml
script:
  - docker build -t $IMAGE:$TAG -f Dockerfile .
  - docker push $IMAGE:$TAG
```

### 8.4 Registry Path Naming

**Issue:** Push denied with "repository does not exist or may require authorization".

**Root Cause:** Registry path must exactly match GitLab project namespace.

**Solution:** Use full project path:
```yaml
# Wrong:
REGISTRY_IMAGE_NAME: "registry.example.com/simulator"

# Correct:
REGISTRY_REPOSITORY: "grandline/rpro/simulator/nodered-simulator"
REGISTRY_IMAGE_NAME: "$GITLAB_REGISTRY_HOST/$REGISTRY_REPOSITORY"
```

### 8.5 Inherited CI/CD Variables

**Issue:** Network errors when pushing to registry with hardcoded hostname.

**Solution:** Use inherited variables from parent group:
- `GITLAB_REGISTRY_HOST` - Registry hostname
- `GITLAB_REGISTRY_USER` - Registry username
- `GITLAB_REGISTRY_PASSWORD` - Registry password (token)

These are configured at the GitLab group level and inherited by all projects.

### 8.6 CI/CD Rules Syntax

**Issue:** Jobs using `only: changes:` don't appear if no files matched.

**Solution:** Use `rules:` syntax with fallback for manual trigger:
```yaml
rules:
  - if: '$CI_COMMIT_BRANCH == "main"'
    changes:
      - docker/nodered/**/*
    when: manual
  # Fallback: always allow manual trigger on main
  - if: '$CI_COMMIT_BRANCH == "main"'
    when: manual
```

### 8.7 Docker Hub Timeout

**Issue:** Build stuck at "load metadata for docker.io/library/php" for >1 hour.

**Root Cause:** Slow or blocked network access to Docker Hub.

**Solution:** Pre-pull base images manually on the build server:
```bash
docker pull php:8.2-fpm-alpine
docker pull composer:latest
docker pull nginx:alpine
docker pull alpine:latest
```

### 8.8 Kubernetes Image Pull Authentication

**Issue:** Pods stuck in `ImagePullBackOff` with 403 Forbidden.

**Root Cause:** Kubernetes needs credentials to pull from private GitLab registry.

**Solution:**
1. Create a docker-registry secret:
```bash
kubectl create secret docker-registry gitlab-registry-secret \
  --docker-server=registry.rpro.digitalsmart.city \
  --docker-username="ghost" \
  --docker-password="<TOKEN>" \
  --docker-email=admin@example.com
```

2. Add `imagePullSecrets` to deployment:
```yaml
spec:
  imagePullSecrets:
    - name: gitlab-registry-secret
  containers:
    ...
```

> **Note:** The secret persists in the cluster. Only recreate if token expires or changes.

### 8.9 Image Tagging Strategy

**Current:** Images tagged with `$CI_COMMIT_SHORT_SHA`.

**Limitation:** Manifest-only changes (like adding imagePullSecrets) create new commit SHA, requiring image rebuild.

**Workaround:** Re-tag existing images instead of rebuilding:
```bash
docker tag image:old-sha image:new-sha
docker push image:new-sha
```

**Future Improvement:** Consider using `latest` tag or semantic versioning for images when only manifests change.
