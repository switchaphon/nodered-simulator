#!/bin/bash
curl -L "https://packages.gitlab.com/install/repositories/runner/gitlab-runner/script.deb.sh" | sudo bash
sudo apt-get install gitlab-runner
apt-cache madison gitlab-runner
sudo apt-get install gitlab-runner=15.11.0

groupadd --gid 998 docker
usermod --append --groups docker gitlab-runner
cp -r /root/.kube /home/gitlab-runner/
chown -R gitlab-runner:gitlab-runner /home/gitlab-runner/.kube/

sudo gitlab-runner register